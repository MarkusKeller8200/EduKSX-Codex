<?php

namespace App\Anzeige;

use App\Bestand\Felder;
use App\Bestand\Importer;
use App\Support\Bereiche;
use App\Support\Zeilen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Rechtsgrundlagen, Quellenkatalog und Textfassungen des übergeordneten Rechts. */
final class Recht
{
    /** @return array<string, mixed> */
    public static function bases(): array
    {
        $today = now()->toDateString();
        $versions = self::versions()->filter(fn (stdClass $v): bool => array_key_exists('verzeichnis', Felder::json($v->extra)))->groupBy('legal_act_id');
        $acts = DB::table('legal_acts')->pluck('act_key', 'id');
        $areas = DB::table('legal_areas')->orderBy('number')->get();
        $number = $areas->pluck('number', 'id');
        $topics = Bereiche::get('querbezuege');
        $entries = DB::table('legal_bases')->where('content_status', 'published')->whereNull('deleted_at')->orderBy('number')->get()->map(function (stdClass $row) use ($versions, $acts, $number, $topics, $today): array {
            $own = $row->legal_act_id === null ? collect() : Zeilen::of($versions, $row->legal_act_id);
            $shown = $own->map(fn (stdClass $v): array => self::version($v, (string) $acts[$row->legal_act_id], $today))->values()->all();
            $current = array_find($shown, fn (array $v): bool => ! $v['kuenftig']);

            return [
                'sachbereich' => $number[$row->legal_area_id],
                'key' => $row->legal_act_id !== null ? $acts[$row->legal_act_id] : null,
                'versionen' => $shown,
                'anzahl_versionen' => count($shown),
                'version' => $current['version'] ?? null,
                'veroeffentlicht' => $current === null ? null : ($current['veroeffentlicht'] ?? $current['inkraft']),
                'themen' => $topics[Importer::firstCitation((string) $row->citation) ?? ''] ?? [],
                'abk' => '',
                'direkt' => [],
                ...Felder::toDisplay('legal_bases', $row),
            ];
        });
        $classes = DB::table('source_classes')->orderBy('code')->get();
        $code = $classes->pluck('code', 'id');

        return [
            ...Verzeichnis::reference('rechtsgrundlagen'),
            'sachbereiche' => $areas->map(fn (stdClass $a): array => ['nr' => $a->number, 'titel' => $a->title])->all(),
            'eintraege' => $entries->values()->all(),
            'quellenklassen' => $classes->map(fn (stdClass $c): array => ['klasse' => $c->code, 'titel' => $c->title, 'aufnahme' => $c->intake])->all(),
            'quellenkatalog' => DB::table('publication_sources')->get()->sortBy(fn (stdClass $s): int => (int) (Felder::json($s->extra)['_position'] ?? 999))->map(function (stdClass $s) use ($code): array {
                $shown = Felder::toDisplay('publication_sources', $s);
                unset($shown['_position']);

                return ['klasse' => $code[$s->source_class_id] ?? null, ...$shown];
            })->values()->all(),
        ];
    }

    /** @return array{erlasse: array<string, array<string, mixed>>, stand: mixed} */
    public static function texts(): array
    {
        $acts = DB::table('legal_acts')->where('has_full_text', true)->whereNotNull('citation')->whereNull('deleted_at')->orderBy('position')->get();
        $versions = self::versions()->whereNotNull('paragraph_count')->groupBy('legal_act_id');
        $references = DB::table('act_references')->orderByDesc('reference_count')->orderBy('position')->get()->groupBy('from_act_id');
        $differences = DB::table('act_version_differences')->pluck('summary', 'new_version_id');
        $topics = Bereiche::get('querbezuege');
        $out = [];
        foreach ($acts as $act) {
            $shown = Zeilen::of($versions, $act->id)->sortBy(fn (stdClass $v): string => sprintf('%s:%05d', $v->valid_from ?? '0000-00-00', Felder::json($v->extra)['text']['position'] ?? 99999))
                ->map(function (stdClass $v) use ($differences): array {
                    $text = Felder::json($v->extra)['text'] ?? [];
                    $hash = $v->file_type === 'PDF' ? 'pdf_sha256' : 'html_sha256';

                    return [
                        'veroeffentlicht' => Felder::displayDate($v->valid_from), 'in_kraft_bis' => Felder::displayDate($v->valid_until), 'seite' => $v->source_url,
                        ...array_diff_key($text, ['position' => 1, 'kopf' => 1]),
                        'nachtrag' => $v->supplement_number, 'seiten' => $v->page_count, 'absaetze' => $v->paragraph_count, 'fussnoten' => $v->footnote_count,
                        $hash => $v->file_sha256 !== null ? trim($v->file_sha256) : null,
                        'delta' => isset($differences[$v->id]) ? Felder::json($differences[$v->id]) : null,
                    ];
                })->values()->all();
            $out[$act->act_key] = [
                'titel' => $act->title, 'fundstelle' => $act->citation, 'ordnungsnummer' => $act->order_number,
                ...Felder::json($act->extra),
                'fassungen' => $shown,
                'verweise' => Zeilen::of($references, $act->id)->map(fn (stdClass $r): array => [$r->target_citation, $r->reference_count])->values()->all(),
                'themen' => $topics[$act->citation] ?? [],
            ];
        }

        return ['erlasse' => $out, 'stand' => Bereiche::get('stand')['texte'] ?? null];
    }

    /**
     * Fassungen des übergeordneten Rechts ohne Volltext.
     *
     * @return Collection<int, stdClass>
     */
    private static function versions(): Collection
    {
        return DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->whereNotNull('legal_acts.citation')->where('act_versions.status', '<>', 'draft')
            ->orderBy('act_versions.position')->get(['act_versions.id', 'legal_act_id', 'label', 'supplement_number', 'published_on', 'valid_from', 'valid_until', 'act_versions.source_url',
                'file_type', 'file_sha256', 'page_count', 'paragraph_count', 'footnote_count', 'act_versions.extra', 'act_versions.position']);
    }

    /** @return array<string, mixed> */
    private static function version(stdClass $v, string $act, string $today): array
    {
        $extra = Felder::json($v->extra);
        unset($extra['verzeichnis'], $extra['text']);

        return [
            'version' => $v->label, 'inkraft' => Felder::displayDate($v->valid_from), 'in_kraft_bis' => Felder::displayDate($v->valid_until),
            'veroeffentlicht' => Felder::displayDate($v->published_on), 'url' => $v->source_url, ...$extra,
            'kuenftig' => $v->valid_from !== null && $v->valid_from > $today,
            'text_key' => $v->paragraph_count !== null ? $act : null, 'text_nachtrag' => $v->paragraph_count !== null ? $v->supplement_number : null,
        ];
    }
}
