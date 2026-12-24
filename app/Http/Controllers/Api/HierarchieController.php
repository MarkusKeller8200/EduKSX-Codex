<?php

namespace App\Http\Controllers\Api;

use App\Anzeige\Hierarchien;
use App\Models\Hierarchiefassung;
use App\Models\Normenhierarchie;
use App\Pflege\Paket;
use App\Schnittstelle\Ressourcen;
use App\Support\Bereiche;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Normenhierarchien über den Schlüssel, ihre Fassungen, Vorschläge und Auszug je Organisation. */
final class HierarchieController
{
    public function show(Request $request, string $key): JsonResponse|Response
    {
        $model = $this->find($key);
        $date = ErlassController::date($request, 'as_of');
        $entry = Paket::entry('norm_hierarchies', $key);
        if ($date !== null) {
            // Die erste Fassung entsteht erst mit der ersten Änderung; bis dahin gilt der heutige Stand seit der Übernahme
            $end = "{$date} 23:59:59";
            $version = $model->versions()->where('valid_from', '<=', $end)->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>', $end))->first();
            abort_if($version === null && ($model->versions()->exists() || $model->created_at->toDateString() > $date), 404);
            $entry = $version->snapshot ?? $entry;
        }
        abort_if($entry === null, 404);

        return ETag::publicJson($request, ['data' => $entry]);
    }

    public function versions(Request $request, string $key): JsonResponse|Response
    {
        $model = $this->find($key);
        $versions = $model->versions()->orderByDesc('version_number')->get()->map(fn (Hierarchiefassung $v): array => [
            'version_number' => $v->version_number, 'valid_from' => $v->valid_from->toIso8601ZuluString(), 'valid_until' => $v->valid_until?->toIso8601ZuluString(),
            'change_summary' => $v->change_summary === null ? null : (object) $v->change_summary, 'change_note' => $v->change_note,
        ])->all();
        if ($versions === []) {
            $versions = [['version_number' => 1, 'valid_from' => $model->created_at->toIso8601ZuluString(), 'valid_until' => null, 'change_summary' => null, 'change_note' => null]];
        }

        return ETag::publicJson($request, ['data' => $versions, 'meta' => ['limit' => count($versions), 'next_cursor' => null, 'has_more' => false], 'links' => ['next' => null]]);
    }

    public function version(Request $request, string $key, string $number): JsonResponse|Response
    {
        $model = $this->find($key);
        abort_unless(ctype_digit($number) && strlen($number) < 9, 404);
        $snapshot = $model->versions()->where('version_number', (int) $number)->first()?->snapshot;
        if ($snapshot === null && (int) $number === 1 && $model->versions()->doesntExist()) {
            $snapshot = Paket::entry('norm_hierarchies', $key);
        }
        abort_if($snapshot === null, 404);

        return ETag::publicJson($request, ['data' => $snapshot]);
    }

    /** Nur mit Dienstkonto: Vorschläge sind bis zur Bestätigung nicht öffentlich (CX22). */
    public function suggestions(string $id): JsonResponse
    {
        $data = array_map(fn (array $s): array => [
            'from_node_key' => $s['von'], 'to_node_key' => $s['nach'], 'relation' => $s['art'], 'location' => $s['stelle'],
            'reference_count' => $s['verweise'], 'excerpt' => $s['text'],
        ], Hierarchien::suggestions($this->shown($id)['id']));

        return response()->json(['data' => $data, 'meta' => ['limit' => count($data), 'next_cursor' => null, 'has_more' => false], 'links' => ['next' => null]], 200, ['Cache-Control' => 'no-store, private']);
    }

    public function publisher(Request $request, string $id, string $publisherKey): JsonResponse|Response
    {
        abort_unless(in_array($publisherKey, array_column(Bereiche::get('organisationen'), 'id'), true), 404);
        $shown = $this->shown($id);
        $examples = array_column($shown['knoten'], 'beispiele', 'id');
        $entry = Paket::entry('norm_hierarchies', $shown['id']) ?? [];
        $entry['nodes'] = array_map(fn (array $node): array => [...$node, ...(isset($examples[$node['node_key']]) ? [
            'examples' => array_values(array_map(fn (array $e): array => ['title' => $e['titel'], 'url' => $e['url']], array_filter($examples[$node['node_key']], fn (array $e): bool => $e['org'] === $publisherKey))),
        ] : [])], $entry['nodes'] ?? []);

        return ETag::publicJson($request, ['data' => $entry]);
    }

    private function find(string $key): Normenhierarchie
    {
        return Normenhierarchie::query()->where('hierarchy_key', $key)->where('content_status', 'published')->whereNull('deleted_at')->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function shown(string $id): array
    {
        $key = Str::isUuid($id) ? Ressourcen::query('norm-hierarchies')->where('id', $id)->value('hierarchy_key') : null;
        $shown = array_find(Bereiche::get('hierarchien'), fn (array $h): bool => $h['id'] === $key);
        abort_if($shown === null, 404);

        return $shown;
    }
}
