<?php

namespace App\Sammlung;

use App\Bestand\Felder;
use App\Fachlogik\Titelsuche;
use App\Models\Erlass;
use App\Models\Mustereintrag;
use App\Models\Publisher;
use App\Support\Bereiche;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Mustersystematik (#36, CX5–CX8): Die Gemeinde ordnet ihre Erlasse den Einträgen zu oder sagt, dass sie ein Dokument nicht
 * hat. Eigene Nummer und Bezeichnung bleiben, ausser sie übernimmt jene des Musters.
 */
final class Muster
{
    /** Gruppen des Nummernplans (CX21, docs/KONZEPT-NUMMERIERUNG.md) */
    private const GROUPS = [
        '100' => 'Allgemeines', '110' => 'Entschädigung von Behörden', '120' => 'Personalrecht', '130' => 'Informationsverwaltung, Datenschutz, ICT', '140' => 'Kommissionen', '150' => 'Zusammenarbeit',
        '200' => 'Schulordnung', '210' => 'Mitwirkung', '220' => 'Lager, Exkursionen, Schulreisen', '230' => 'Dispensation, Jokertage, Sonderpädagogik',
        '300' => 'Tagesstrukturen', '310' => 'Musikschule, Freifächer, Bibliothek', '320' => 'Schülertransport, Schulweg',
        '400' => 'Benutzung der Schulanlagen', '410' => 'Sportanlagen', '420' => 'Freiwillige Lager, Freizeitangebote',
        '500' => 'Gebühren (themenübergreifend)', '510' => 'Haushaltführung',
    ];

    /** @var Collection<int, stdClass>|null */
    private static ?Collection $entries = null;

    /**
     * Veröffentlichte Einträge; ohne eigenes Suchmuster gilt jenes des Pflichtkatalogs.
     *
     * @return Collection<int, stdClass>
     */
    public static function entries(): Collection
    {
        return self::$entries ??= DB::table('template_entries as t')->leftJoin('mandatory_documents as d', fn ($j) => $j->on('d.document_key', '=', 't.document_key')->whereNull('d.deleted_at'))
            ->where('t.content_status', 'published')->whereNull('t.deleted_at')->orderBy('t.area_number')->orderBy('t.position')
            ->selectRaw('t.id, t.entry_key, t.number, t.title, t.area_number, t.area_title, t.act_type, t.document_class, t.remark, d.obligation,
                coalesce(t.match_pattern, d.match_pattern) as pattern, coalesce(t.exclusion_pattern, d.exclusion_pattern) as exclusion')->get();
    }

    /** Nummer und Titel; Führungsdokumente haben keine Nummer. */
    public static function label(stdClass|Mustereintrag|null $entry): string
    {
        return trim($entry?->number.' '.$entry?->title);
    }

    /** Überschrift der Gruppe, z. B. «120 Personalrecht» */
    public static function group(?string $number): string
    {
        $group = strtok((string) $number, '.');

        return match (true) {
            $group === false => 'Ohne Nummer: Führungsdokumente ausserhalb der Rechtssammlung',
            isset(self::GROUPS[$group]) => "{$group} ".self::GROUPS[$group],
            default => $group,
        };
    }

    public static function forget(): void
    {
        self::$entries = null;
    }

    /** Eintrag, dessen Nummer, Titel oder beides genau so im Dateinamen bzw. Titel steht (CX15). */
    public static function exact(string $name): ?stdClass
    {
        $wanted = self::plain($name);

        return $wanted === '' ? null : self::entries()->first(fn (stdClass $e): bool => in_array($wanted, [self::plain($e->title), self::plain(self::label($e))], true));
    }

    /** Eintrag, der über das Suchmuster zum Titel passt: nur ein Vorschlag. */
    public static function similar(string $title): ?stdClass
    {
        $normal = Titelsuche::normalize($title);

        return Titelsuche::isDecision($normal) ? null : self::entries()->first(fn (stdClass $e): bool => ! Titelsuche::found($e->exclusion, $normal) && Titelsuche::found($e->pattern, $normal));
    }

    /** Kleinschreibung ohne Satzzeichen; «1.01_Gemeindeordnung (Stand 2024).pdf» entspricht «1.01 Gemeindeordnung». */
    public static function plain(string $name): string
    {
        // Dateiname nach Konzept: «120.1_2022-08-01_Personalverordnung.pdf»
        $name = (string) preg_replace('/^(\d{1,3}(?:\.\d{1,3})+)[\s_-]+(?:19|20)\d\d[-_.]?\d\d[-_.]?\d\d(?=[\s_-])/u', '$1', trim($name));
        $name = (string) preg_replace(['/\.(pdf|md)$/i', '/\(?\b(?:vom|stand|fassung|version)\b.*$/iu', '/[\s_-]*(?:(?:19|20)\d\d[-_.]?\d\d[-_.]?\d\d|\d{1,2}\.\d{1,2}\.(?:19|20)\d\d)\s*$/u'], '', trim($name));

        return trim((string) preg_replace('/[^a-z0-9.]+/', ' ', Titelsuche::normalize($name)), ' .');
    }

    /** @return list<array<string, mixed>> je Eintrag Stand, zugeordnete Erlasse und Vorschlag */
    public static function overview(Publisher $publisher): array
    {
        $acts = Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->orderBy('title')->get(['id', 'title', 'order_number', 'template_entry_id']);
        $excluded = DB::table('template_exclusions')->where('publisher_id', $publisher->id)->pluck('template_entry_id')->flip();
        $free = $acts->whereNull('template_entry_id');
        $suggested = [];
        foreach ($free as $act) {
            $entry = self::exact($act->title) ?? self::similar($act->title);
            if ($entry !== null) {
                $suggested[$entry->id][] = $act->id;
            }
        }

        return array_values(self::entries()->map(function (stdClass $e) use ($acts, $excluded, $suggested): array {
            $own = $acts->where('template_entry_id', $e->id)->pluck('id')->values()->all();

            return [
                'id' => $e->id, 'nummer' => $e->number, 'titel' => $e->title, 'bereich' => "{$e->area_number} {$e->area_title}", 'stufe' => $e->obligation, 'bemerkung' => $e->remark,
                'stand' => $own !== [] ? 'zugeordnet' : ($excluded->has($e->id) ? 'fehlt' : 'offen'), 'erlasse' => $own, 'vorschlag' => $suggested[$e->id] ?? [],
            ];
        })->all());
    }

    public static function assign(Publisher $publisher, Mustereintrag $entry, Erlass $act, bool $adopt, ?string $userId): void
    {
        DB::transaction(function () use ($publisher, $entry, $act, $adopt, $userId): void {
            $values = ['template_entry_id' => $entry->id, 'updated_by_id' => $userId];
            if ($adopt) {
                // Angaben aus der Übernahme gelten vor den Spalten
                $extra = array_diff_key(Felder::json($act->getAttribute('extra')), ['titel' => 1, 'original_titel' => 1, ...($entry->number === null ? [] : ['nummer' => 1])]);
                $values += ['title' => $entry->title, 'order_number' => $entry->number ?? $act->getAttribute('order_number'), 'original_title' => $act->getAttribute('original_title') ?? $act->title, 'extra' => json_encode((object) $extra, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];
            }
            $act->update($values);
            DB::table('template_exclusions')->where('publisher_id', $publisher->id)->where('template_entry_id', $entry->id)->delete();
        });
    }

    /** Die Gemeinde hat dieses Dokument nicht (CX6); in der Gegenüberstellung steht dann «kein Erlass» (CX8). */
    public static function exclude(Publisher $publisher, Mustereintrag $entry, ?string $userId): void
    {
        DB::table('template_exclusions')->insertOrIgnore(['id' => (string) Str::uuid7(), 'publisher_id' => $publisher->id, 'template_entry_id' => $entry->id, 'decided_at' => now(), 'decided_by_id' => $userId]);
        Bereiche::flush();
    }

    public static function reopen(Publisher $publisher, Mustereintrag $entry): void
    {
        DB::transaction(function () use ($publisher, $entry): void {
            DB::table('template_exclusions')->where('publisher_id', $publisher->id)->where('template_entry_id', $entry->id)->delete();
            Erlass::query()->where('publisher_id', $publisher->id)->where('template_entry_id', $entry->id)->get()->each(fn (Erlass $a) => $a->update(['template_entry_id' => null]));
        });
        Bereiche::flush();
    }

    /**
     * Gegenüberstellung der Sammlungen, die mit dem Muster arbeiten.
     *
     * @return array{bereiche: list<array{titel: string, eintraege: list<array<string, mixed>>}>, organisationen: list<array{id: string, kurz: string, entschieden: int}>}
     */
    public static function comparison(): array
    {
        $assigned = Erlasse::published(DB::table('legal_acts'), current: true)->join('publishers', 'publishers.id', '=', 'publisher_id')->whereNotNull('template_entry_id')->whereNull('legal_acts.deleted_at')->whereNull('publishers.deleted_at')
            ->orderBy('legal_acts.title')->get(['template_entry_id', 'publisher_key', 'act_key', 'legal_acts.title', 'order_number']);
        $excluded = DB::table('template_exclusions')->join('publishers', 'publishers.id', '=', 'publisher_id')->whereNull('publishers.deleted_at')->get(['template_entry_id', 'publisher_key']);
        $cells = [];
        foreach ($excluded as $x) {
            $cells[$x->template_entry_id][$x->publisher_key] = [];
        }
        foreach ($assigned as $a) {
            $cells[$a->template_entry_id][$a->publisher_key][] = ['vid' => $a->act_key, 'titel' => $a->title, 'nummer' => $a->order_number];
        }
        $published = self::entries();
        $decided = array_count_values(array_merge(...array_map(fn (stdClass $e): array => array_keys($cells[$e->id] ?? []), $published->all()), ...[[]]));

        return [
            'bereiche' => array_values($published->groupBy('area_number')->map(fn (Collection $group): array => [
                'titel' => "{$group->first()?->area_number} {$group->first()?->area_title}",
                'eintraege' => array_values($group->map(fn (stdClass $e): array => ['id' => $e->entry_key, 'nummer' => $e->number, 'gruppe' => self::group($e->number), 'titel' => $e->title, 'stufe' => $e->obligation, 'typ' => $e->document_class, 'bemerkung' => $e->remark, 'zellen' => (object) ($cells[$e->id] ?? [])])->all()),
            ])->all()),
            'organisationen' => array_values(DB::table('publishers')->whereIn('publisher_key', array_map(strval(...), array_keys($decided)))->orderBy('position')->orderBy('name')->get()
                ->map(fn (stdClass $p): array => ['id' => $p->publisher_key, 'kurz' => $p->short_name ?? $p->name, 'entschieden' => $decided[$p->publisher_key]])->all()),
        ];
    }
}
