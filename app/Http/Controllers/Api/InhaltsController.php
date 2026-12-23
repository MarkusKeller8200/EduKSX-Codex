<?php

namespace App\Http\Controllers\Api;

use App\Models\Inhaltsaenderung;
use App\Models\Inhaltsimport;
use App\Pflege\Format;
use App\Pflege\Lieferung;
use App\Pflege\Paket;
use App\Pflege\Tabellen;
use App\Schnittstelle\Beschreibung;
use App\Support\Bereiche;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Inhaltspakete ausgeben und entgegennehmen. Geschrieben wird nur mit Dienstkonto und nur als Entwurf (CDX-F-20 bis 24). */
final class InhaltsController
{
    public function __construct(private readonly Lieferung $delivery) {}

    public function export(Request $request): JsonResponse|Response
    {
        $format = (string) ($request->query('format') ?? 'json');
        $parts = array_values(array_filter(explode(',', (string) $request->string('parts'))));
        if (! in_array($format, ['json', 'xlsx', 'csv'], true) || array_diff($parts, array_keys(Format::TYPES)) !== []) {
            throw ProblemException::common(422, 'validation_failed', 'format ist json, xlsx oder csv; parts nennt Teile des Inhaltspakets.');
        }
        $bundle = Paket::export($parts === [] ? null : $parts);
        if ($format === 'json') {
            return ETag::publicJson($request, $bundle);
        }
        $etag = '"'.hash('xxh128', Bereiche::revision().$format.implode(',', $parts)).'"';
        if ($request->headers->get('If-None-Match') === $etag) {
            return new Response('', 304, ['ETag' => $etag]);
        }
        $sheets = Tabellen::sheets($bundle);

        return new Response($format === 'xlsx' ? Tabellen::xlsx($sheets) : Tabellen::csv($sheets), 200, [
            'Content-Type' => $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'application/zip',
            'Content-Disposition' => 'attachment; filename="codex-inhalte.'.($format === 'xlsx' ? 'xlsx' : 'zip').'"', 'ETag' => $etag, 'Cache-Control' => 'public, max-age=60',
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['source_kind' => Rule::in(array_keys(Inhaltsimport::SOURCES)), 'status' => Rule::in(array_keys(Inhaltsimport::STATUSES))]);
        $page = CursorPagination::paginate(Inhaltsimport::query()->where($filters), $request, ['created_at'], '-created_at', fn (mixed $i): array => $this->present($i, false));

        return response()->json($page, headers: ETag::privateHeaders());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['data' => $this->present($this->find($id))], headers: ETag::privateHeaders());
    }

    public function bundle(Request $request): JsonResponse
    {
        $apply = $this->mode($request);
        $bundle = $request->json()->all();

        return $this->created($this->delivery->submit($bundle, $apply, ['source_kind' => 'api', 'file_sha256' => hash('sha256', $request->getContent())]));
    }

    public function file(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:20480'], 'source_kind' => Rule::in(['csv', 'xlsx', 'ai_research']), 'research_note' => ['nullable', 'string', 'max:5000']]);
        $apply = $this->mode($request);
        $file = $request->file('file');
        ['bundle' => $bundle, 'kind' => $kind] = Tabellen::read($file);

        return $this->created($this->delivery->submit($bundle, $apply, [
            'source_kind' => $request->string('source_kind')->toString() ?: $kind, 'file_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'file_sha256' => hash_file('sha256', (string) $file->getRealPath()) ?: null, 'research_note' => $request->input('research_note'),
        ]));
    }

    public function apply(string $id): JsonResponse
    {
        $import = $this->find($id);
        if ($import->mode !== 'dry_run' || $import->status !== 'validated') {
            throw ProblemException::common(409, 'conflict', 'Nur ein fehlerfreier Probelauf lässt sich übernehmen.');
        }

        return $this->created($this->delivery->applyDryRun($import));
    }

    public function put(Request $request, string $key): JsonResponse
    {
        [$list, $field] = $this->list($request);
        $entry = $request->json()->all();
        if (($entry[$field] ?? $key) !== $key) {
            throw ProblemException::common(422, 'validation_failed', "«{$field}» weicht vom Schlüssel in der Adresse ab.");
        }

        return $this->created($this->delivery->submit(['format_version' => Format::VERSION, $list => [[...$entry, $field => $key]]], ! $request->boolean('dry_run'), ['source_kind' => 'api']));
    }

    public function destroy(Request $request, string $key): JsonResponse
    {
        [$list] = $this->list($request);
        abort_if(Paket::entry($list, $key) === null, 404);

        return $this->created($this->delivery->submit(['format_version' => Format::VERSION, 'delete_keys' => [$list => [$key]]], ! $request->boolean('dry_run'), ['source_kind' => 'api']));
    }

    /** @return array{string, string} Teil des Pakets und Name des Schlüssels */
    private function list(Request $request): array
    {
        $list = str_replace('-', '_', explode('/', $request->path())[2]);

        return [$list, Format::TYPES[$list]['key']];
    }

    private function mode(Request $request): bool
    {
        $mode = (string) ($request->input('mode') ?? 'dry_run');
        if (! in_array($mode, ['dry_run', 'apply'], true)) {
            throw ProblemException::common(422, 'validation_failed', 'mode ist dry_run oder apply.');
        }

        return $mode === 'apply';
    }

    private function find(string $id): Inhaltsimport
    {
        return Inhaltsimport::query()->where('id', Str::isUuid($id) ? $id : null)->firstOrFail();
    }

    private function created(Inhaltsimport $import): JsonResponse
    {
        return response()->json(['data' => $this->present($import->refresh())], 201, ETag::privateHeaders());
    }

    /** @return array<string, mixed> */
    private function present(Inhaltsimport $import, bool $items = true): array
    {
        $data = Beschreibung::resource('ContentImport', (object) $import->getAttributes());

        return $items ? [...$data, 'items' => $import->items->map(fn (Inhaltsaenderung $i): array => [
            'content_type' => $i->content_type, 'content_key' => $i->content_key, 'action' => $i->action, 'outcome' => $i->outcome, 'messages' => $i->messageList(), 'changes' => $i->changes,
        ])->all()] : $data;
    }
}
