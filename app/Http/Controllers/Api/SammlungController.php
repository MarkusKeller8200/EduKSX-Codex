<?php

namespace App\Http\Controllers\Api;

use App\Sammlung\Erlasse;
use App\Schnittstelle\Einbettung;
use App\Schnittstelle\Ressourcen;
use App\Support\Bereiche;
use App\Support\Zeilen;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/** Zusammengestellte Antworten: Stand, Übersicht, Rubrikenbaum, Einbettung, Matrix und Rechtsänderungen. */
final class SammlungController
{
    public function status(Request $request): JsonResponse|Response
    {
        return ETag::publicJson($request, [
            'module' => 'codex', 'version' => (string) config('codex.version'), 'api_version' => 'v1', 'data_as_of' => (string) (Bereiche::get('grund')['stand'] ?? ''),
            'license' => ['name' => 'CC BY 4.0', 'url' => 'https://creativecommons.org/licenses/by/4.0/deed.de', 'attribution' => 'EduKSX-Codex'],
            'documentation' => url('/api/docs'),
        ]);
    }

    public function overview(Request $request): JsonResponse|Response
    {
        $publishers = collect(Bereiche::get('organisationen'));
        $districts = DB::table('municipalities')->groupBy('district')->orderBy('district')->selectRaw("district, count(*) as anzahl, count(*) filter (where capture_status <> 'open') as erfasst")->get();

        return ETag::publicJson($request, ['data' => [
            'municipality_count' => DB::table('municipalities')->count(),
            'school_community_count' => DB::table('school_communities')->count(),
            'captured_count' => $publishers->count(),
            'document_count' => (int) $publishers->sum('anzahl_dokumente'),
            'districts' => $districts->map(fn (stdClass $d): array => ['district' => $d->district, 'municipality_count' => (int) $d->anzahl, 'captured_count' => (int) $d->erfasst])->all(),
            'action_items' => $publishers->map(fn (array $p): array => ['publisher_key' => $p['id'], 'name' => $p['name'], 'failed_checks' => count(array_filter($p['leitfaden'], fn (array $c): bool => $c['status'] === 'nein'))])
                ->where('failed_checks', '>', 0)->sortByDesc('failed_checks')->values()->all(),
        ]]);
    }

    public function sectionTree(Request $request, string $id): JsonResponse|Response
    {
        abort_unless(Str::isUuid($id) && Ressourcen::query('publishers')->where('id', $id)->exists(), 404);
        $publisher = (string) DB::table('publishers')->where('id', $id)->value('name');
        $versions = Ressourcen::versions(ErlassController::date($request, 'valid_on') ?? now()->toDateString());
        $acts = Erlasse::published(DB::table('legal_acts'), current: true)->where('publisher_id', $id)->whereNull('deleted_at')->orderBy('position')->orderBy('title')->get();
        $versions = $versions->whereIn('legal_act_id', $acts->pluck('id'))->get(['legal_act_id', 'label', 'file_url', 'source_url'])->groupBy('legal_act_id');
        $hits = $acts->groupBy('section_id')->map(fn (Collection $list): array => array_values($list->map(function (stdClass $a) use ($versions, $publisher): array {
            $version = Zeilen::of($versions, $a->id)->first();

            return ['legal_act_id' => $a->id, 'title' => $a->title, 'publisher_name' => $publisher, 'version_label' => $version?->label, 'location' => null, 'excerpt' => '',
                'type' => $a->citation === null ? 'document' : 'legal_act', 'url' => $version->file_url ?? $version->source_url ?? null];
        })->all()))->all();

        return ETag::publicJson($request, ['data' => self::tree(DB::table('sections')->where('publisher_id', $id)->orderBy('position')->get(), null, $hits)]);
    }

    public function embed(Request $request, string $publisherKey): JsonResponse|Response
    {
        $data = Einbettung::of($publisherKey);
        abort_if($data === null, 404);

        return ETag::publicJson($request, ['data' => $data], 300);
    }

    public function matrix(Request $request): JsonResponse|Response
    {
        $known = array_column(Bereiche::get('organisationen'), 'id');
        $keys = $request->query('publisher_keys');
        $keys = array_values(array_filter(is_array($keys) ? $keys : explode(',', (string) $keys), fn (mixed $k): bool => is_string($k) && $k !== ''));
        if (array_diff($keys, $known) !== []) {
            throw ProblemException::common(422, 'validation_failed', 'publisher_keys enthält unbekannte Organisationen.');
        }
        $keys = $keys === [] ? $known : $keys;
        $matrix = Bereiche::get('matrix');
        $mandatory = $request->filled('is_mandatory') ? $request->boolean('is_mandatory') : null;
        $rows = array_filter($matrix['zeilen'], fn (array $r): bool => $mandatory === null || ($r['pflicht'] ?? false) === $mandatory);

        return ETag::publicJson($request, ['data' => ['publisher_keys' => $keys, 'rows' => array_values(array_map(fn (array $r): array => [
            'row_key' => $r['key'], 'menu' => implode(' › ', array_filter([$r['menu'], $r['unter'] ?? null])), 'document' => $r['dok'], 'obligation' => $r['stufe'] ?? null,
            'cells' => (object) array_map(fn (array $cell): array => [
                'status' => ['ja' => 'found', 'unsicher' => 'uncertain'][$cell['status'] ?? ''] ?? ($cell['status'] ?? 'found'),
                'documents' => array_map(fn (array $d): array => ['title' => $d['titel'], 'url' => $d['url'] ?? null], $cell['docs'] ?? []),
                'notes' => $cell['hinweise'] ?? [],
            ], array_filter(array_intersect_key($matrix['zellen'][$r['key']] ?? [], array_flip($keys)), fn (array $cell): bool => ($cell['status'] ?? '') !== 'nein')),
        ], $rows))]]);
    }

    public function legalChanges(Request $request): JsonResponse|Response
    {
        $since = ErlassController::date($request, 'since');
        $publisher = null;
        if ($request->filled('publisher_id')) {
            $id = (string) $request->string('publisher_id');
            $publisher = Str::isUuid($id) ? DB::table('publishers')->where('id', $id)->value('publisher_key') : null;
            abort_if($publisher === null, 404);
        }
        $data = [];
        foreach (Bereiche::get('monitoring')['aenderungen'] as $change) {
            $on = preg_match('/^(\d\d)\.(\d\d)\.(\d{4})$/', (string) $change['datum'], $m) === 1 ? "{$m[3]}-{$m[2]}-{$m[1]}" : null;
            $affected = array_values(array_unique([...array_column($change['dokumente'], 'org'), ...array_keys($change['kenntnis'])]));
            if (($since !== null && ($on === null || $on < $since)) || ($publisher !== null && ! in_array($publisher, $affected, true))) {
                continue;
            }
            $data[] = [
                'citation' => $change['fundstelle'], 'title' => $change['titel'], 'old_version' => $change['von'], 'new_version' => $change['nach'], 'effective_on' => $on,
                'changed_locations' => array_map(fn (array $s): array => ['location' => $s['stelle'], 'changes' => array_map(fn (array $c): array => ['operation' => ['neu' => 'added', 'gestrichen' => 'removed'][$c['op']] ?? 'changed', 'text' => $c['text']], $s['aenderungen'])], $change['stellen']),
                'affected_publishers' => $affected,
            ];
        }

        return ETag::publicJson($request, ['data' => $data, 'meta' => ['limit' => count($data), 'next_cursor' => null, 'has_more' => false], 'links' => ['next' => null]]);
    }

    /**
     * @param  Collection<int, stdClass>  $sections
     * @param  array<array-key, list<array<string, mixed>>>  $acts
     * @return list<array<string, mixed>>
     */
    private static function tree(Collection $sections, ?string $parent, array $acts): array
    {
        return array_values($sections->where('parent_id', $parent)->map(fn (stdClass $s): array => [
            'id' => $s->id, 'number' => $s->number, 'title' => $s->title, 'children' => self::tree($sections, $s->id, $acts), 'acts' => $acts[$s->id] ?? [],
        ])->all());
    }
}
