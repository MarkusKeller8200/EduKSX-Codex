<?php

namespace App\Anzeige;

use App\Bestand\Felder;
use App\Fachlogik\Titelsuche;
use App\Support\Bereiche;
use App\Support\Zeilen;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Struktur-Matrix und Pflichtkatalog: welche Organisation hat welches Dokument. */
final class Matrix
{
    private const CATALOGUE_MENU = '0 Pflichtkatalog Schulgemeinde (Recherche, zu prüfen)';

    /** @return array<string, mixed> */
    public static function catalogue(): array
    {
        $entries = DB::table('mandatory_documents')->where('content_status', 'published')->whereNull('deleted_at')->orderBy('position')->get()->groupBy('category_id');

        return [
            ...Verzeichnis::reference('pflichtkatalog'),
            'kategorien' => DB::table('mandatory_document_categories')->orderBy('number')->get()->map(fn (stdClass $c): array => [
                'nr' => $c->number, 'titel' => $c->title,
                'eintraege' => Zeilen::of($entries, $c->id)->map(fn (stdClass $e): array => ['uuid' => $e->id, ...Felder::toDisplay('mandatory_documents', $e)])->values()->all(),
            ])->all(),
        ];
    }

    /** @return array{zeilen: list<array<string, mixed>>, zellen: array<string, array<string, array<string, mixed>>>, nicht_zugeordnet: array<string, list<array<string, mixed>>>, pflicht: array<string, array<string, mixed>>} */
    public static function all(): array
    {
        $byKey = array_column(Bereiche::get('dokumente'), null, 'vid');
        [$assigned, $stored] = self::stored($byKey);
        [$rows, $cells, $summary] = self::mandatory($stored);
        foreach (DB::table('matrix_rows')->whereNull('mandatory_document_id')->orderBy('position')->get() as $row) {
            $rows[] = Felder::toDisplay('matrix_rows', $row);
            if (isset($stored[$row->row_key])) {
                $cells[$row->row_key] = $stored[$row->row_key];
            }
        }
        $open = [];
        foreach (Bereiche::get('dokumente') as $d) {
            if (! isset($assigned[$d['vid']])) {
                $open[$d['org']][] = ['titel' => $d['titel'], 'url' => $d['url'], 'pfad' => $d['pfad']];
            }
        }

        return ['zeilen' => $rows, 'zellen' => $cells, 'nicht_zugeordnet' => $open, 'pflicht' => $summary];
    }

    /**
     * Gespeicherte Zellen: feste Zeilen und Zuordnungen von Hand.
     *
     * @param  array<array-key, array<string, mixed>>  $byKey
     * @return array{array<string, true>, array<string, array<string, array<string, mixed>>>} zugeordnete Dokumente, Zellen
     */
    private static function stored(array $byKey): array
    {
        $cells = [];
        $assigned = [];
        foreach (DB::table('matrix_cells')->join('matrix_rows', 'matrix_rows.id', '=', 'matrix_row_id')->join('publishers', 'publishers.id', '=', 'publisher_id')
            ->orderBy('matrix_rows.position')->orderBy('publishers.position')->get(['row_key', 'publisher_key', 'matrix_cells.status', 'notes', 'assignment']) as $cell) {
            $cells[$cell->row_key][$cell->publisher_key] = ['status' => Felder::fromColumn('zelle', $cell->status), 'docs' => [], 'hinweise' => Felder::phpArray($cell->notes), ...($cell->assignment === 'manual' ? ['hand' => true] : [])];
        }
        $documents = DB::table('matrix_cell_acts')->join('matrix_cells', 'matrix_cells.id', '=', 'matrix_cell_id')->join('matrix_rows', 'matrix_rows.id', '=', 'matrix_row_id')
            ->join('publishers', 'publishers.id', '=', 'publisher_id')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')
            ->orderBy('matrix_cell_acts.position')->get(['row_key', 'publisher_key', 'act_key']);
        foreach ($documents as $d) {
            $document = $byKey[$d->act_key] ?? null;
            $assigned[$d->act_key] = true;
            if ($document !== null) {
                $cells[$d->row_key][$d->publisher_key]['docs'][] = ['titel' => $document['titel'], 'url' => $document['url'], 'ablage' => null];
            }
        }

        return [$assigned, $cells];
    }

    /**
     * Pflichtkatalog je Organisation: Treffer über die Suchmuster; «keine Relevanz» der Redaktion zählt nicht mit. Die Bemerkung dazu ist intern und
     * geht nur an die Redaktion (App\Fachlogik\Pruefstand).
     *
     * @param  array<string, array<string, array<string, mixed>>>  $stored  Zuordnungen von Hand gehen den Suchmustern vor
     * @return array{list<array<string, mixed>>, array<string, array<string, array<string, mixed>>>, array<string, array<string, mixed>>}
     */
    private static function mandatory(array $stored): array
    {
        $documents = [];
        foreach (Bereiche::get('dokumente') as $d) {
            $title = Titelsuche::normalize($d['titel']);
            if (! Titelsuche::isDecision($title)) {
                $documents[$d['org']][] = [$title, ['titel' => $d['titel'], 'url' => $d['url'], 'ablage' => null]];
            }
        }
        $excluded = [];
        foreach (DB::table('mandatory_document_assessments')->join('publishers', 'publishers.id', '=', 'publisher_id')->join('mandatory_documents', 'mandatory_documents.id', '=', 'mandatory_document_id')
            ->where('is_relevant', false)->whereNull('mandatory_document_assessments.deleted_at')->get(['publisher_key', 'document_key', 'reason', 'decided_at']) as $a) {
            $excluded[$a->publisher_key][$a->document_key] = ['grund' => $a->reason, 'am' => $a->decided_at === null ? null : substr((string) $a->decided_at, 0, 10)];
        }
        $rows = [];
        $cells = [];
        /** @var array<string, array{relevanz: string, grund: string, stufen: array<string, array{int, int}>, keine_relevanz: array<string, mixed>}> $summary */
        $summary = [];
        /** @var list<array{nr: int, titel: string, eintraege: list<array<string, mixed>>}> $categories */
        $categories = self::catalogue()['kategorien'];
        $publishers = Bereiche::get('organisationen');
        foreach ($publishers as $p) {
            [$relevance, $reason] = self::relevance($p, $publishers);
            $summary[$p['id']] = ['relevanz' => $relevance, 'grund' => $reason, 'stufen' => ['P' => [0, 0], 'B' => [0, 0], 'O' => [0, 0]], 'keine_relevanz' => $excluded[$p['id']] ?? []];
        }
        foreach ($categories as $category) {
            foreach ($category['eintraege'] as $e) {
                $rows[] = ['menu' => self::CATALOGUE_MENU, 'unter' => "{$category['nr']} {$category['titel']}", 'dok' => $e['dokument'], 'key' => $e['id'], 'sammel' => false,
                    'stufe' => $e['stufe'], 'pflicht' => true, 'aufnahme' => $e['aufnahme'], 'typ' => $e['typ']];
                foreach ($publishers as $p) {
                    if (isset($excluded[$p['id']][$e['id']])) {
                        continue;
                    }
                    [$found, $total] = $summary[$p['id']]['stufen'][$e['stufe']];
                    $summary[$p['id']]['stufen'][$e['stufe']] = [$found, $total + 1];
                    if (isset($stored[$e['id']][$p['id']])) {
                        $cells[$e['id']][$p['id']] = $stored[$e['id']][$p['id']];
                        if ($stored[$e['id']][$p['id']]['status'] === 'ja') {
                            $summary[$p['id']]['stufen'][$e['stufe']] = [$found + 1, $total + 1];
                        }

                        continue;
                    }
                    $found = [];
                    $certain = false;
                    foreach ($documents[$p['id']] ?? [] as [$title, $document]) {
                        if (Titelsuche::found($e['ohne'], $title)) {
                            continue;
                        }
                        $sure = Titelsuche::found($e['muster'], $title);
                        if ($sure || Titelsuche::found($e['muster_unsicher'], $title)) {
                            $certain = $certain || $sure;
                            $found[] = $document;
                        }
                    }
                    if ($found !== []) {
                        $cells[$e['id']][$p['id']] = ['status' => $certain ? 'ja' : 'unsicher', 'docs' => $found, 'hinweise' => $certain ? [] : ['nur ähnlicher Titel']];
                        [$count, $total] = $summary[$p['id']]['stufen'][$e['stufe']];
                        $summary[$p['id']]['stufen'][$e['stufe']] = [$count + ($certain ? 1 : 0), $total];
                    }
                }
            }
        }

        return [$rows, $cells, $summary];
    }

    /**
     * @param  array<string, mixed>  $publisher
     * @param  array<array-key, mixed>  $all
     * @return array{string, string}
     */
    private static function relevance(array $publisher, array $all): array
    {
        if ($publisher['typ'] !== 'Politische Gemeinde') {
            return ['ja', 'Schulgemeinde bzw. Schule'];
        }
        if (! str_starts_with((string) ($publisher['einheit'] ?? ''), 'Einheitsgemeinde')) {
            return ['nein', 'Politische Gemeinde ohne Schulaufgaben – Schule hat eigene Rechtssammlung'];
        }

        return array_any($all, fn (array $o): bool => $o['typ'] === 'Schule der Einheitsgemeinde' && $o['sitz'] === $publisher['sitz'])
            ? ['teilweise', 'Einheitsgemeinde – Schulerlasse in der eigenen Sammlung der Schule erfasst']
            : ['ja', 'Einheitsgemeinde – Schulerlasse in der Rechtssammlung der Gemeinde'];
    }
}
