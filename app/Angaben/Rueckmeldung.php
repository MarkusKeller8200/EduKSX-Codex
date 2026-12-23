<?php

namespace App\Angaben;

use App\Bestand\Felder;
use App\Models\Korrektur;
use App\Models\Pruefeinladung;
use App\Models\Standort;
use App\Models\User;
use App\Support\Bereiche;
use EduKSX\Core\Data\DataChanges;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Rückmeldung einer Schulverwaltung: bestätigen oder Korrekturen je Feld; die Redaktion übernimmt oder lehnt ab (CDX-F-40). */
final class Rueckmeldung
{
    public const FIELDS = [
        'authority_name' => 'Behörde', 'contact_office' => 'Kontaktstelle', 'street' => 'Strasse', 'postal_locality' => 'PLZ Ort', 'phone' => 'Telefon',
        'email' => 'E-Mail (Funktionsadresse)', 'website_url' => 'Website', 'belongs' => 'gehört zum Schulträger', 'school_level' => 'Stufe',
        'missing_site' => 'fehlendes Schulhaus', 'members' => 'Mitgliedgemeinden', 'remark' => 'Bemerkung',
    ];

    public const SOURCE = 'Angabe der Verwaltung';

    /**
     * @param  array{verwaltungen?: array<string, array<string, string|null>>, anlagen?: array<string, array{belongs: bool, school_level: string|null}>, fehlend?: string|null, mitglieder?: string|null, bemerkung?: string|null}  $input
     * @return list<array{target_table: string, target_id: string|null, field_name: string, old_value: string|null, new_value: string|null}> Abweichungen vom heutigen Stand
     */
    public static function differences(Traeger $owner, array $input): array
    {
        $out = [];
        $add = function (string $table, ?string $id, string $field, ?string $old, ?string $new) use (&$out): void {
            [$old, $new] = [trim((string) $old), trim((string) $new)];
            if ($old !== $new) {
                $out[] = ['target_table' => $table, 'target_id' => $id, 'field_name' => $field, 'old_value' => $old === '' ? null : $old, 'new_value' => $new === '' ? null : $new];
            }
        };
        foreach ($owner->administrations() as $site) {
            foreach (Traeger::administration($site) as $field => $value) {
                if (array_key_exists($field, $input['verwaltungen'][$site->id] ?? [])) {
                    $add('school_sites', $site->id, $field, $value, $input['verwaltungen'][$site->id][$field]);
                }
            }
        }
        foreach ($owner->sites() as $site) {
            $given = $input['anlagen'][$site->id] ?? null;
            if ($given !== null) {
                $add('school_sites', $site->id, 'belongs', 'ja', $given['belongs'] ? 'ja' : 'nein');
                $add('school_sites', $site->id, 'school_level', $site->school_level, $given['school_level']);
            }
        }
        foreach (preg_split('/\R/', (string) ($input['fehlend'] ?? '')) ?: [] as $line) {
            $add('school_sites', null, 'missing_site', null, $line);
        }
        if ($owner->members() !== null && filled($input['mitglieder'] ?? null)) {
            $add('school_community_members', $owner->row->id, 'members', implode(', ', $owner->members()), $input['mitglieder']);
        }
        $add($owner->table, $owner->row->id, 'remark', null, $input['bemerkung'] ?? null);

        return $out;
    }

    /** @param  list<array<string, string|null>>  $differences */
    public static function submit(Pruefeinladung $invitation, array $differences): void
    {
        DB::transaction(function () use ($invitation, $differences): void {
            $locked = Pruefeinladung::query()->with('campaign')->lockForUpdate()->findOrFail($invitation->id);
            if ($locked->status !== 'redeemed' || ! Pin::usable($locked)) {
                throw ValidationException::withMessages(['pin' => 'Diese Prüfung ist schon abgeschlossen oder abgelaufen.']);
            }
            foreach ($differences as $difference) {
                $locked->corrections()->create($difference);
            }
            // Der PIN ist mit dem Einreichen verbraucht
            $locked->update(['status' => $differences === [] ? 'confirmed' : 'corrected', 'pin_prefix' => null, 'pin_hash' => '']);
            if ($differences === []) {
                foreach (Traeger::of($locked)->administrations() as $site) {
                    $site->update(['last_checked_on' => now()->toDateString()]);
                }
            }
        });
    }

    public static function decide(Korrektur $correction, bool $accept, User $user): void
    {
        DB::transaction(function () use ($correction, $accept, $user): void {
            $row = Korrektur::query()->with('invitation')->lockForUpdate()->findOrFail($correction->id);
            if ($row->status !== 'proposed') {
                throw ValidationException::withMessages(['korrektur' => 'Darüber wurde schon entschieden.']);
            }
            if ($accept) {
                self::apply($row, $user);
            }
            $row->update(['status' => $accept ? 'accepted' : 'rejected', 'reviewed_at' => now(), 'reviewed_by_id' => $user->id]);
        });
        Bereiche::flush();
    }

    private static function apply(Korrektur $c, User $user): void
    {
        match ($c->field_name) {
            'remark' => null,   // nur zur Kenntnis
            'members' => self::members($c),
            'missing_site' => self::newSite($c, $user),
            default => self::site($c, $user),
        };
    }

    private static function site(Korrektur $c, User $user): void
    {
        $site = Standort::query()->lockForUpdate()->findOrFail($c->target_id);
        $extra = Felder::json($site->getAttribute('extra'));
        $value = $c->new_value;
        $values = match ($c->field_name) {
            'postal_locality' => preg_match('/^(\d{4})\s+(.+)$/u', (string) $value, $m) === 1 ? ['postal_code' => $m[1], 'locality' => $m[2]]
                : throw ValidationException::withMessages(['korrektur' => '«PLZ Ort» ist nicht lesbar, erwartet wird z. B. «8466 Trüllikon».']),
            'contact_office' => [],
            'belongs' => $value === 'nein' ? ['school_community_id' => null, 'provider_municipality_id' => null, 'is_provider_derived' => false, 'provider_note' => 'gehört laut Verwaltung nicht zu '.Traeger::of($c->invitation)->name()] : [],
            default => [$c->field_name => $value],
        };
        // Angaben aus der Übernahme gelten in der Anzeige vor den Spalten
        $stale = match ($c->field_name) {
            'street', 'postal_locality' => ['adresse', 'adresse_amtlich', 'adresse_hinweis', 'plz_abweichend', 'ort'],
            'website_url' => ['websites'], 'email' => ['email_entfernt'], 'belongs' => ['traeger', 'traeger_alt'], 'school_level' => ['stufe'], 'authority_name' => ['behoerde'],
            default => [],
        };
        $extra = array_diff_key($extra, array_flip($stale));
        if ($c->field_name === 'contact_office') {
            $extra = [...$extra, 'kontaktstelle' => $value];
        }
        $site->update([...$values, 'extra' => self::encode($extra), 'source' => self::SOURCE, 'last_checked_on' => now()->toDateString(), 'updated_by_id' => $user->id]);
    }

    /** «Name, Adresse, Stufe» je Zeile; Lage und Zuordnung ergänzt die Redaktion bzw. der nächste Abgleich */
    private static function newSite(Korrektur $c, User $user): void
    {
        $owner = Traeger::of($c->invitation);
        $parts = array_values(array_filter(array_map(trim(...), explode(',', (string) $c->new_value)), fn (string $p): bool => $p !== ''));
        $level = null;
        if (count($parts) > 1 && preg_match('/^(prim|kinderg|kg|sek|beide|p$|s$|v$)/i', $parts[count($parts) - 1], $m) === 1) {
            array_pop($parts);
            $level = match (strtolower($m[1])) {
                'sek', 's' => 'S', 'beide', 'v' => 'V', default => 'P'
            };
        }
        $name = array_shift($parts) ?? throw ValidationException::withMessages(['korrektur' => 'Der Name des Schulhauses fehlt.']);
        $place = null;
        foreach ($parts as $i => $part) {
            if (preg_match('/^(\d{4})\s+(.+)$/u', $part, $m) === 1) {
                $place = [$m[1], $m[2]];
                unset($parts[$i]);
            }
        }
        $id = (string) Str::uuid7();
        Standort::query()->create([
            'site_key' => "verwaltung-{$id}", 'site_type' => 'school_building', 'name' => $name, 'school_level' => $level, 'street' => $parts === [] ? null : implode(', ', $parts),
            'postal_code' => $place[0] ?? null, 'locality' => $place[1] ?? null, 'school_community_id' => $owner->isCommunity() ? $owner->row->id : null,
            'provider_municipality_id' => $owner->isCommunity() ? null : $owner->row->id, 'municipality_id' => $owner->isCommunity() ? null : $owner->row->id,
            'source' => self::SOURCE, 'last_checked_on' => now()->toDateString(), 'created_by_id' => $user->id, 'updated_by_id' => $user->id, 'position' => 1 + (int) Standort::query()->max('position'),
            'extra' => self::encode(['traeger' => $owner->name(), 'gemeinde' => $owner->isCommunity() ? ($place[1] ?? $owner->row->seat) : $owner->name(), 'lage_zu_pruefen' => true]),
        ]);
    }

    /** Vollständige Liste der Mitgliedgemeinden, mit Komma getrennt */
    private static function members(Korrektur $c): void
    {
        $names = array_values(array_unique(array_filter(array_map(trim(...), preg_split('/[,;\n]/', (string) $c->new_value) ?: []))));
        // Der amtliche Name kann einen Zusatz tragen: «Pfäffikon» meint «Pfäffikon (ZH)»
        $known = DB::table('municipalities')->pluck('id', 'name')->mapWithKeys(fn (string $id, string $name): array => [$name => $id, (string) preg_replace('/\s*\(.*\)$/', '', $name) => $id]);
        $missing = array_diff($names, $known->keys()->all());
        if ($missing !== [] || $names === []) {
            throw ValidationException::withMessages(['korrektur' => 'Nicht als Gemeinde erkannt: '.implode(', ', $missing).'. Bitte bei der Verwaltung nachfragen und den Vorschlag ablehnen.']);
        }
        DB::table('school_community_members')->where('school_community_id', $c->target_id)->delete();
        foreach ($names as $position => $name) {
            DB::table('school_community_members')->insert(['school_community_id' => $c->target_id, 'municipality_id' => $known[$name], 'is_confirmed' => true, 'position' => $position]);
        }
        $extra = array_diff_key(Felder::json(DB::table('school_communities')->where('id', $c->target_id)->value('extra')), ['mitglieder_quelle' => 1]);
        DB::table('school_communities')->where('id', $c->target_id)->update(['is_membership_confirmed' => true, 'source' => self::SOURCE.', '.now()->format('d.m.Y'), 'extra' => self::encode($extra), 'updated_at' => now()]);
        DataChanges::write('school_communities', (string) $c->target_id, 'updated', ['members' => ['old' => $c->old_value, 'new' => implode(', ', $names)]]);
    }

    /** @param  array<string, mixed>  $extra */
    private static function encode(array $extra): string
    {
        return json_encode((object) $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
