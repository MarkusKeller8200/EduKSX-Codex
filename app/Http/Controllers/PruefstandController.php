<?php

namespace App\Http\Controllers;

use App\Fachlogik\Pruefstand;
use App\Fachlogik\Rechtsaenderung;
use App\Models\Empfaenger;
use App\Models\Pflichtbeurteilung;
use App\Models\Pruefauftrag;
use App\Models\Publisher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Angaben der Redaktion direkt in den Ansichten: «keine Relevanz», Prüfliste und Empfänger je Organisation. */
class PruefstandController extends Controller
{
    /** @var list<string> */
    private const REASONS = ['does_not_exist', 'not_to_regulate', 'regulated_elsewhere', 'other'];

    public function relevance(Request $request, string $org, string $eintrag): Response
    {
        $publisher = $this->publisher($org);
        $document = DB::table('mandatory_documents')->where('document_key', $eintrag)->whereNull('deleted_at')->value('id');
        abort_if($document === null, 404);
        $values = $request->validate([
            'keine_relevanz' => ['required', 'boolean'],
            'grund' => ['required_if:keine_relevanz,true', Rule::in(self::REASONS)],
            'notiz' => ['nullable', 'string', 'max:500'],
        ]);
        $irrelevant = (bool) $values['keine_relevanz'];
        Pflichtbeurteilung::updateOrCreate(['publisher_id' => $publisher->id, 'mandatory_document_id' => $document], [
            'is_relevant' => ! $irrelevant, 'reason' => $irrelevant ? $values['grund'] : null, 'note' => $irrelevant ? ($values['notiz'] ?? null) : null,
            'decided_by_id' => $request->user()?->getAuthIdentifier(), 'decided_at' => now(),
        ]);

        return response()->noContent();
    }

    public function review(Request $request, string $org, Rechtsaenderung $changes): Response
    {
        $publisher = $this->publisher($org);
        $values = $request->validate([
            'erlass' => ['required', 'string', 'max:60'], 'fassung' => ['required', 'string', 'max:60'], 'titel' => ['required', 'string', 'max:500'],
            'status' => ['required', Rule::in(Pruefstand::STATUSES)], 'notiz' => ['nullable', 'string', 'max:500'],
        ]);
        $find = fn (): ?Pruefauftrag => Pruefauftrag::query()->where('publisher_id', $publisher->id)
            ->whereIn('difference_id', DB::table('act_version_differences')->join('act_versions', 'act_versions.id', '=', 'new_version_id')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')
                ->where('act_key', $values['erlass'])->where('supplement_number', $values['fassung'])->select('act_version_differences.id'))
            ->whereIn('legal_act_id', DB::table('legal_acts')->where('publisher_id', $publisher->id)->where('title', $values['titel'])->select('id'))->first();
        $item = $find();
        if ($item === null) {
            $changes->createReviews();   // Aufträge entstehen erst bei der ersten Bearbeitung oder über codex:rechtsaenderungen
            $item = $find();
        }
        abort_if($item === null, 404);
        $checked = $values['status'] !== 'open';
        $item->update(['status' => $values['status'], 'note' => $checked ? ($values['notiz'] ?? null) : null, 'checked_by_id' => $checked ? $request->user()?->getAuthIdentifier() : null, 'checked_at' => $checked ? now() : null]);

        return response()->noContent();
    }

    public function recipient(Request $request, string $org, string $rolle): Response
    {
        $publisher = $this->publisher($org);
        abort_unless(in_array($rolle, Pruefstand::ROLES, true), 404);
        $values = $request->validate(['aktiv' => ['required', 'boolean'], 'email' => ['nullable', 'email', 'max:200'], 'anlass' => ['required', Rule::in(['evidence_changed', 'all'])]]);
        Empfaenger::updateOrCreate(['publisher_id' => $publisher->id, 'recipient_role' => $rolle], ['is_active' => (bool) $values['aktiv'], 'email' => $values['email'] ?? null, 'notify_on' => $values['anlass']]);

        return response()->noContent();
    }

    private function publisher(string $key): Publisher
    {
        $publisher = Publisher::query()->where('publisher_key', $key)->whereNull('deleted_at')->firstOrFail();
        Gate::authorize('publisher.edit', $publisher->id);

        return $publisher;
    }
}
