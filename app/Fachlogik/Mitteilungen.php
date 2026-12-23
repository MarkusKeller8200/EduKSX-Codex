<?php

namespace App\Fachlogik;

use App\Angaben\Traeger;
use App\Bestand\Felder;
use App\Mail\Rechtsaenderungen;
use EduKSX\Core\Mail\MailConnections;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

/**
 * Mitteilungen bei Rechtsänderungen (CDX-F-28, CDX-F-32): je Adresse eine gesammelte E-Mail, jede Änderung nur einmal.
 * Verschickt wird erst, wenn die Administration es einschaltet.
 *
 * @phpstan-type Aenderung array{id: string, erlass: string, datum: string, zur_kenntnis: bool, stellen: list<string>, dokumente: list<string>, anzahl: int}
 */
final class Mitteilungen
{
    public const SETTING = 'mitteilungen.aktiv';

    /** Ältere Änderungen gelten als bekannt; sonst wäre die erste Mitteilung eine lange Liste */
    private const MONTHS = 12;

    public function __construct(private readonly Rechtsaenderung $changes, private readonly Settings $settings) {}

    /** @return list<array{organisation: string, name: string, adressen: array<string, list<Aenderung>>, ohne_adresse: bool}> was heute zu melden wäre */
    public function pending(): array
    {
        $changes = $this->changes();
        $publishers = DB::table('publishers')->where('level', 'municipal')->whereNull('deleted_at')->orderBy('name')->get(['id', 'publisher_key', 'name', 'publisher_type', 'seat', 'municipality_id', 'school_community_id']);
        $rows = DB::table('change_notification_recipients')->whereNull('deleted_at')->get()->groupBy('publisher_id');
        $done = DB::table('change_notifications')->get(['difference_id', 'publisher_id', 'recipient_hash'])->map(fn (stdClass $r): string => "{$r->difference_id}|{$r->publisher_id}|{$r->recipient_hash}")->flip();
        $out = [];
        foreach ($publishers as $publisher) {
            $own = $changes[$publisher->publisher_key] ?? [];
            if ($own === []) {
                continue;
            }
            [$recipients, $missing] = $this->recipients($publisher, $rows->get($publisher->id)?->keyBy('recipient_role')->all() ?? []);
            $addresses = [];
            foreach ($recipients as $email => $all) {
                $open = array_values(array_filter($own, fn (array $c): bool => ($all || ! $c['zur_kenntnis']) && ! isset($done["{$c['id']}|{$publisher->id}|".self::hash($email)])));
                if ($open !== []) {
                    $addresses[$email] = $open;
                }
            }
            $missing = $missing && $recipients === [] && array_any($own, fn (array $c): bool => ! $c['zur_kenntnis']);
            if ($addresses !== [] || $missing) {
                $out[] = ['organisation' => $publisher->publisher_key, 'name' => $publisher->name, 'adressen' => $addresses, 'ohne_adresse' => $missing];
            }
        }

        return $out;
    }

    /** @return array{verschickt: int, gescheitert: int} */
    public function send(): array
    {
        $result = ['verschickt' => 0, 'gescheitert' => 0];
        if (! $this->settings->enabled(self::SETTING) || ! MailConnections::configured()) {
            return $result;
        }
        $this->changes->createReviews();
        $ids = DB::table('publishers')->pluck('id', 'publisher_key');
        foreach ($this->pending() as $entry) {
            foreach ($entry['adressen'] as $email => $changes) {
                try {
                    Mail::to($email)->send(new Rechtsaenderungen($entry['name'], $entry['organisation'], $changes));
                } catch (Throwable $e) {
                    report($e);   // bleibt offen, der nächste Lauf versucht es nochmals
                    $result['gescheitert']++;

                    continue;
                }
                DB::table('change_notifications')->insertOrIgnore(array_map(fn (array $c): array => ['id' => (string) Str::uuid7(), 'difference_id' => $c['id'], 'publisher_id' => $ids[$entry['organisation']], 'recipient_hash' => self::hash($email)], $changes));
                $result['verschickt']++;
            }
        }

        return $result;
    }

    /**
     * Adressen und ob sie auch «zur Kenntnis» wollen. Ohne Einstellung gelten alle vier Rollen, ohne eigene Adresse die
     * Funktionsadresse der Verwaltung (Entscheid 22.11.2026).
     *
     * @param  array<array-key, stdClass>  $rows
     * @return array{array<string, bool>, bool} Empfänger; ob jemand mangels Adresse leer ausgeht
     */
    private function recipients(stdClass $publisher, array $rows): array
    {
        $out = [];
        $missing = false;
        $default = null;
        foreach ([...Pruefstand::ROLES, 'other'] as $role) {
            $row = $rows[$role] ?? null;
            if ($row === null ? $role === 'other' : ! $row->is_active) {
                continue;
            }
            $email = $row?->email ?: ($default ??= self::functional($publisher) ?? '');
            if ($email === '') {
                $missing = true;

                continue;
            }
            $email = mb_strtolower($email);
            $out[$email] = ($out[$email] ?? false) || $row?->notify_on === 'all';
        }

        return [$out, $missing];
    }

    private static function functional(stdClass $publisher): ?string
    {
        foreach (['school_communities' => $publisher->school_community_id, 'municipalities' => $publisher->municipality_id] as $table => $id) {
            if ($id !== null) {
                return new Traeger($table, DB::table($table)->where('id', $id)->sole())->email();
            }
        }
        // Ohne Verknüpfung über den Namen: «Primarschule Trüllikon» ist die «Primarschulgemeinde» mit Sitz Trüllikon
        $plain = fn (string $name): string => (string) preg_replace('/[^a-z]+/', '', Titelsuche::normalize($name));
        $names = [$plain($publisher->name), $plain("{$publisher->publisher_type} {$publisher->seat}")];

        return Traeger::all()->first(fn (Traeger $t): bool => $t->isCommunity() ? in_array($plain($t->name()), $names, true) : $t->name() === $publisher->seat)?->email();
    }

    /** @return array<string, list<Aenderung>> Änderungen je Organisation, neueste zuerst */
    private function changes(): array
    {
        $since = now()->subMonths(self::MONTHS)->toDateString();
        $ids = DB::table('act_version_differences')->join('act_versions', 'act_versions.id', '=', 'new_version_id')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')
            ->get(['act_version_differences.id', 'act_key', 'supplement_number'])->mapWithKeys(fn (stdClass $d): array => ["{$d->act_key}:{$d->supplement_number}" => $d->id]);
        $out = [];
        foreach ($this->changes->all()['aenderungen'] as $change) {
            $id = $ids["{$change['nr']}:{$change['nach']}"] ?? null;
            if ($id === null || (string) Felder::isoDate((string) $change['datum']) < $since) {
                continue;
            }
            $base = ['id' => $id, 'erlass' => trim("{$change['titel']}, {$change['fundstelle']}", ', '), 'datum' => (string) $change['datum']];
            $documents = [];
            foreach ($change['dokumente'] as $d) {
                $documents[$d['org']]['titel'][$d['titel']] = true;
                $documents[$d['org']]['stellen'] = array_values(array_unique([...($documents[$d['org']]['stellen'] ?? []), ...$d['stellen']]));
            }
            foreach ($documents as $org => $d) {
                $titles = array_map(strval(...), array_keys($d['titel']));
                $out[$org][] = [...$base, 'zur_kenntnis' => false, 'stellen' => $d['stellen'], 'dokumente' => $titles, 'anzahl' => count($titles)];
            }
            foreach (array_diff_key($change['kenntnis'], $documents) as $org => $count) {
                $out[$org][] = [...$base, 'zur_kenntnis' => true, 'stellen' => [], 'dokumente' => [], 'anzahl' => $count];
            }
        }

        return $out;
    }

    /** Gespeichert wird nur der Fingerabdruck der Adresse */
    private static function hash(string $email): string
    {
        return hash_hmac('sha256', $email, (string) config('app.key'));
    }
}
