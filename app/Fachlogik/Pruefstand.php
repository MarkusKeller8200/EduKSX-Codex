<?php

namespace App\Fachlogik;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use stdClass;

/**
 * Interne Angaben der Redaktion zu den öffentlichen Ansichten: Bemerkungen zu «keine Relevanz», Stand der Prüfliste und
 * Empfänger der Mitteilungen. Ohne Anmeldung leer, sonst nur die zugeteilten Organisationen.
 */
final class Pruefstand
{
    public const ROLES = ['school_administration', 'school_board', 'school_management', 'municipal_clerk'];

    /** Stand eines Prüfauftrags (CDX-F-28); offen bleibt er auch, solange eine Anpassung nötig ist */
    public const STATUSES = ['open', 'checked_no_change', 'adaptation_needed', 'adapted', 'not_relevant'];

    /** @return array<string, string> Bemerkung je Katalogeintrag */
    public static function notes(string $publisher): array
    {
        $id = self::editable()[$publisher] ?? null;

        return $id === null ? [] : DB::table('mandatory_document_assessments')->join('mandatory_documents', 'mandatory_documents.id', '=', 'mandatory_document_id')
            ->where('publisher_id', $id)->where('is_relevant', false)->whereNull('mandatory_document_assessments.deleted_at')->whereNotNull('note')->pluck('note', 'document_key')->all();
    }

    /**
     * Bearbeitete Prüfaufträge («Erlass|Fassung|Organisation|Titel» → Stand) und Empfänger je Organisation.
     *
     * @return array{geprueft: object, empfaenger: object}|null
     */
    public static function reviews(): ?array
    {
        $publishers = self::editable();
        if ($publishers === []) {
            return null;
        }
        $checked = [];
        foreach (DB::table('change_review_items')->join('act_version_differences', 'act_version_differences.id', '=', 'difference_id')->join('act_versions', 'act_versions.id', '=', 'new_version_id')
            ->join('legal_acts as changed', 'changed.id', '=', 'act_versions.legal_act_id')->join('legal_acts as document', 'document.id', '=', 'change_review_items.legal_act_id')
            ->join('publishers', 'publishers.id', '=', 'change_review_items.publisher_id')->whereIn('publishers.id', $publishers)->where('change_review_items.status', '<>', 'open')
            ->get(['changed.act_key', 'supplement_number', 'publisher_key', 'document.title', 'change_review_items.status', 'change_review_items.note', 'checked_at']) as $item) {
            $checked["{$item->act_key}|{$item->supplement_number}|{$item->publisher_key}|{$item->title}"] = ['status' => $item->status, 'am' => substr((string) $item->checked_at, 0, 10), 'notiz' => (string) $item->note];
        }
        // Vorgabe: alle vier Rollen werden informiert (Entscheid 22.11.2026)
        $recipients = array_fill_keys(array_keys($publishers), array_fill_keys(self::ROLES, ['aktiv' => true, 'email' => '', 'anlass' => 'evidence_changed']));
        foreach (DB::table('change_notification_recipients')->join('publishers', 'publishers.id', '=', 'publisher_id')->whereIn('publishers.id', $publishers)
            ->whereIn('recipient_role', self::ROLES)->whereNull('change_notification_recipients.deleted_at')->get(['publisher_key', 'recipient_role', 'change_notification_recipients.email', 'notify_on', 'change_notification_recipients.is_active']) as $r) {
            $recipients[$r->publisher_key][$r->recipient_role] = ['aktiv' => (bool) $r->is_active, 'email' => (string) $r->email, 'anlass' => $r->notify_on];
        }

        return ['geprueft' => (object) $checked, 'empfaenger' => (object) $recipients];
    }

    /** @return array<string, string> Organisationen, die das angemeldete Konto pflegen darf (Schlüssel → Kennung) */
    private static function editable(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || Gate::denies('content.edit')) {
            return [];
        }
        $all = DB::table('publishers')->whereNull('deleted_at')->get(['id', 'publisher_key']);
        $assigned = $user->isAdmin() ? collect() : $user->publishers()->pluck('publishers.id');

        return $all->filter(fn (stdClass $p): bool => $assigned->isEmpty() || $assigned->contains($p->id))->pluck('id', 'publisher_key')->all();
    }
}
