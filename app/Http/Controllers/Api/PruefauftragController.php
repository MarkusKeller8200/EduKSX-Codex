<?php

namespace App\Http\Controllers\Api;

use App\Fachlogik\Pruefstand;
use App\Models\Pflichtbeurteilung;
use App\Models\Pruefauftrag;
use App\Models\Publisher;
use App\Schnittstelle\Beschreibung;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Prüfaufträge lesen und ihren Stand setzen (CDX-F-28), Relevanz der Pflichtdokumente setzen (CDX-F-27). Nur mit Dienstkonto. */
final class PruefauftragController
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['publisher_id' => 'uuid', 'difference_id' => 'uuid', 'status' => Rule::in(Pruefstand::STATUSES), 'grade' => Rule::in(['evidence_changed', 'act_changed'])]);
        $page = CursorPagination::paginate(Pruefauftrag::query()->whereNull('deleted_at')->where($filters), $request, ['created_at', 'updated_at'], '-created_at', self::present(...));

        return response()->json($page, headers: ETag::privateHeaders());
    }

    public function show(string $id): JsonResponse
    {
        return self::item(self::find($id));
    }

    /** JSON Merge Patch: nur Status und Bemerkung, ein fehlendes Feld bleibt unverändert. */
    public function update(Request $request, string $id): JsonResponse
    {
        $item = self::find($id);
        ETag::requireMatch($request, $item);
        $values = $request->validate(['status' => ['sometimes', 'required', Rule::in(Pruefstand::STATUSES)], 'note' => ['nullable', 'string', 'max:500']]);
        if ($values === [] || array_diff(array_keys($request->json()->all()), ['status', 'note']) !== []) {
            throw ProblemException::common(422, 'validation_failed', 'Ändern lassen sich nur «status» und «note».');
        }
        $item->decide($values['status'] ?? (string) $item->getAttribute('status'), array_key_exists('note', $values) ? $values['note'] : $item->getAttribute('note'), null);

        return self::item($item);
    }

    public function relevance(Request $request, string $publisher, string $document): JsonResponse
    {
        $owner = Publisher::query()->where('publisher_key', $publisher)->where('level', 'municipal')->whereNull('deleted_at')->firstOrFail();
        $entry = DB::table('mandatory_documents')->where('document_key', $document)->where('content_status', 'published')->whereNull('deleted_at')->value('id');
        abort_if($entry === null, 404);
        $values = $request->validate(['is_relevant' => ['required', 'boolean'], 'reason' => ['nullable', 'required_if:is_relevant,false', Rule::in(Pflichtbeurteilung::REASONS)], 'note' => ['nullable', 'string', 'max:500']]);
        $assessment = Pflichtbeurteilung::decide($owner->id, (string) $entry, (bool) $values['is_relevant'], $values['reason'] ?? null, $values['note'] ?? null, null);

        return response()->json(['data' => Beschreibung::resource('MandatoryDocumentAssessment', (object) $assessment->refresh()->getAttributes())], headers: ETag::privateHeaders());
    }

    private static function find(string $id): Pruefauftrag
    {
        abort_unless(Str::isUuid($id), 404);

        return Pruefauftrag::query()->whereNull('deleted_at')->findOrFail($id);
    }

    private static function item(Pruefauftrag $item): JsonResponse
    {
        return ETag::withModel(response()->json(['data' => self::present($item)], headers: ETag::privateHeaders()), $item);
    }

    /** @return array<string, mixed> */
    private static function present(Pruefauftrag $item): array
    {
        return Beschreibung::resource('ChangeReviewItem', (object) $item->getAttributes());
    }
}
