<?php

namespace App\Anzeige;

use App\Bestand\Felder;
use App\Sammlung\Erlasse;
use App\Support\Zeilen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Rechtssammlungen der Gemeinden und Schulgemeinden mit Rubriken, Dokumenten, Analyse und Leitfaden-Prüfung. */
final class Dokumente
{
    /** @return list<array<string, mixed>> */
    public static function publishers(): array
    {
        $publishers = DB::table('publishers')->where('level', 'municipal')->whereNull('deleted_at')->orderBy('position')->orderBy('name')->get();
        $sections = DB::table('sections')->orderBy('position')->get()->groupBy('publisher_id');
        $acts = Erlasse::published(DB::table('legal_acts'), current: true)->whereIn('publisher_id', $publishers->pluck('id'))->whereNull('deleted_at')->orderBy('position')->orderBy('title')->get()->groupBy('section_id');
        $versions = DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->whereIn('publisher_id', $publishers->pluck('id'))
            ->where('act_versions.status', '<>', 'draft')->orderByRaw("act_versions.status = 'current' desc, act_versions.valid_from desc nulls last")->orderBy('act_versions.position')->get(['act_versions.*'])->groupBy('legal_act_id');
        $analyses = DB::table('collection_analyses')->orderBy('analysis_number')->get()->groupBy('publisher_id');
        $checks = DB::table('guideline_checks')->join('guideline_rules', 'guideline_rules.id', '=', 'guideline_rule_id')
            ->orderBy('guideline_rules.position')->get(['collection_analysis_id', 'clause', 'title', 'status', 'guideline_checks.text'])->groupBy('collection_analysis_id');

        return array_values($publishers->map(function (stdClass $row) use ($sections, $acts, $versions, $analyses, $checks): array {
            $tree = self::tree(Zeilen::of($sections, $row->id), null, $acts, $versions);
            $documents = self::documents($tree);
            $runs = Zeilen::of($analyses, $row->id);
            $last = $runs->last();

            return [
                ...Felder::toDisplay('publishers', $row),
                'sections' => $tree,
                'anzahl_dokumente' => count($documents),
                'anzahl_rubriken' => count($tree),
                'max_tiefe' => self::depth($tree),
                'arten' => array_count_values(array_column($documents, 'art')),
                'typen' => array_count_values(array_column($documents, 'typ')),
                'befunde' => $last !== null ? Felder::phpArray($last->findings) : [],
                'analysen' => $runs->map(fn (stdClass $run): array => Felder::toDisplay('collection_analyses', $run))->values()->all(),
                'analyse_version' => $last?->analysis_number,
                'analysiert_am' => Felder::displayDate($last?->analysed_on),
                'leitfaden' => $last === null ? [] : Zeilen::of($checks, $last->id)->map(fn (stdClass $check): array => [
                    'ziffer' => $check->clause, 'titel' => $check->title, 'status' => Felder::fromColumn('pruefung', $check->status), 'text' => $check->text,
                ])->values()->all(),
            ];
        })->all());
    }

    /**
     * Alle Dokumente mit Herausgeber und Pfad, für Suche und Zuordnungen.
     *
     * @return list<array<string, mixed>> org, orgname, typ, titel, url, vid, pfad, art, doktyp, nummer
     */
    public static function flat(): array
    {
        $out = [];
        foreach (self::publishers() as $publisher) {
            self::collect($publisher, $publisher['sections'], '', $out);
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $publisher
     * @param  list<array<string, mixed>>  $sections
     * @param  list<array<string, mixed>>  $out
     */
    private static function collect(array $publisher, array $sections, string $path, array &$out): void
    {
        foreach ($sections as $section) {
            $here = $path === '' ? $section['titel'] : "{$path} › {$section['titel']}";
            foreach ($section['dokumente'] as $d) {
                $out[] = ['org' => $publisher['id'], 'orgname' => $publisher['kurz'], 'typ' => $publisher['typ'], 'titel' => $d['titel'], 'url' => $d['url'],
                    'vid' => $d['vid'], 'pfad' => $here, 'art' => (string) $d['art'], 'doktyp' => (string) $d['typ'], 'nummer' => (string) ($d['nummer'] ?? '')];
            }
            self::collect($publisher, $section['kinder'], $here, $out);
        }
    }

    /**
     * @param  Collection<int, stdClass>  $sections
     * @param  Collection<array-key, Collection<int, stdClass>>  $acts
     * @param  Collection<array-key, Collection<int, stdClass>>  $versions
     * @return list<array<string, mixed>>
     */
    private static function tree(Collection $sections, ?string $parent, Collection $acts, Collection $versions): array
    {
        return array_values($sections->where('parent_id', $parent)->map(fn (stdClass $section): array => [
            'id' => $section->id,
            'titel' => $section->title,
            'nummer' => $section->number,
            'kinder' => self::tree($sections, $section->id, $acts, $versions),
            'dokumente' => Zeilen::of($acts, $section->id)->map(fn (stdClass $act): array => self::document($act, Zeilen::of($versions, $act->id)))->values()->all(),
        ])->all());
    }

    /**
     * @param  Collection<int, stdClass>  $versions
     * @return array<string, mixed>
     */
    public static function document(stdClass $act, Collection $versions): array
    {
        $shown = $versions->map(fn (stdClass $version): array => array_diff_key(Felder::toDisplay('act_versions', $version), ['groesse' => 1, 'datum' => 1]))->values()->all();
        $current = $versions->first();
        $extra = Felder::json($current->extra ?? null);
        $first = $shown[0] ?? null;

        return [
            ...Felder::toDisplay('legal_acts', $act),
            'url' => $first['url'] ?? null,
            'groesse' => $extra['groesse'] ?? null,
            'datum' => $extra['datum'] ?? null,
            'veroeffentlicht' => $first['veroeffentlicht'] ?? null,
            'gueltig_seit' => $first['gueltig_seit'] ?? null,
            'datum_herkunft' => $current->date_origin ?? null,
            'versionen' => $shown,
            'anzahl_versionen' => count($shown),
            ...($versions->contains(fn (stdClass $v): bool => $v->text_markdown !== null) ? ['text' => true] : []),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    public static function documents(array $sections): array
    {
        $out = [];
        foreach ($sections as $section) {
            array_push($out, ...array_values($section['dokumente']), ...self::documents($section['kinder']));
        }

        return $out;
    }

    /** @param  list<array<string, mixed>>  $sections */
    private static function depth(array $sections): int
    {
        return $sections === [] ? 0 : 1 + max(array_map(fn (array $s): int => self::depth($s['kinder']), $sections));
    }
}
