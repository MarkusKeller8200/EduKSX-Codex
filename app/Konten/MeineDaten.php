<?php

namespace App\Konten;

use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Auskunft zu einem Konto (DB-Standard B8, #44): alles zur Person als JSON, für sie selbst und für die Administration bei
 * einer schriftlichen Anfrage. Geheimes steht nur als vorhanden oder nicht darin.
 */
final class MeineDaten
{
    public static function download(User $user): JsonResponse
    {
        LocalLogin::log('account.data_exported', details: ['account' => $user->id]);

        return response()->json(self::export($user), 200, [
            'Content-Disposition' => 'attachment; filename="codex-meine-daten-'.now()->format('Y-m-d').'.json"', 'Cache-Control' => 'private, no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return array{exported_at: string, application: string, sections: array<string, array{title: string, rows: list<array<string, mixed>>}>} */
    public static function export(User $user): array
    {
        $id = $user->id;
        $email = mb_strtolower($user->email);
        $sections = [
            'account' => ['Konto', collect([(object) [
                ...$user->only(['id', 'name', 'email', 'role', 'is_active', 'last_login_at', 'created_at', 'updated_at']), 'two_factor_confirmed_at' => $user->getAttribute('two_factor_confirmed_at'),
                'has_password' => $user->password !== '', 'remaining_recovery_codes' => count($user->two_factor_recovery_codes ?? []),
            ]])],
            'assigned_collections' => ['Zugeteilte Sammlungen', DB::table('publisher_editors')->join('publishers', 'publishers.id', '=', 'publisher_id')->where('user_id', $id)->orderBy('name')->get(['publisher_key', 'name', 'publisher_editors.created_at'])],
            'passkeys' => ['Passkeys', DB::table('auth_passkeys')->where('account_id', $id)->get(['label', 'transports', 'created_on', 'last_used_on'])],
            'ai_access' => ['Zugang zu einem KI-Anbieter (der Schlüssel selbst steht nicht hier)', DB::table('ai_accesses')->where('user_id', $id)->get(['provider', 'product_id', 'model', 'created_at'])],
            'sessions' => ['Aktive Sitzungen', DB::table('sessions')->where('user_id', $id)->get(['ip_address', 'user_agent', 'last_activity'])],
            'pending_links' => ['Offene Links zum Setzen des Passworts', DB::table('invitation_tokens')->where('email', $email)->get(['email', 'created_at'])->concat(DB::table('password_reset_tokens')->where('email', $email)->get(['email', 'created_at']))],
            'notification_recipient' => ['Empfang von Mitteilungen bei Rechtsänderungen mit dieser Adresse', DB::table('change_notification_recipients')->join('publishers', 'publishers.id', '=', 'publisher_id')->whereRaw('lower(email) = ?', [$email])->get(['publisher_key', 'recipient_role', 'change_notification_recipients.name', 'email', 'notify_on', 'change_notification_recipients.is_active'])],
            'data_review_invitations' => ['Einladungen «Angaben prüfen» an diese Adresse', DB::table('data_review_invitations')->whereRaw('lower(recipient_email) = ?', [$email])->get(['recipient_email', 'status', 'created_at'])],
            'security_events' => ['Sicherheitsprotokoll', DB::table('security_events')->where(fn ($q) => $q->where('actor_id', $id)->orWhere('target_id', $id)->orWhere('details->account', $id))->orderBy('occurred_at')->get(['occurred_at', 'action', 'result', 'reason'])],
            'service_accounts' => ['Vorgänge zu Dienstkonten', DB::table('service_account_audit')->where('actor_id', $id)->get(['*'])->map(fn (stdClass $r): stdClass => (object) array_diff_key((array) $r, ['id' => 1, 'actor_id' => 1]))],
            'changes' => ['Bearbeitete Inhalte (Verlauf)', DB::table('data_changes')->where('actor_id', $id)->orderBy('occurred_at')->get(['occurred_at', 'action', 'subject_type', 'subject_id'])],
            'authorship' => ['Vermerke «angelegt, geändert, geprüft von» je Tabelle', self::authorship($id)],
        ];

        return ['exported_at' => now()->toIso8601String(), 'application' => 'EduKSX-Codex', 'sections' => array_map(fn (array $s): array => ['title' => $s[0], 'rows' => array_values($s[1]->map(fn (object $r): array => (array) $r)->all())], $sections)];
    }

    /**
     * Alle Spalten `…_by_id` des Schemas; neue Tabellen sind damit ohne Zutun dabei.
     *
     * @return Collection<int, stdClass>
     */
    private static function authorship(string $id): Collection
    {
        $columns = DB::select("SELECT table_name, column_name FROM information_schema.columns WHERE table_schema = current_schema() AND right(column_name, 6) = '_by_id' ORDER BY table_name, column_name");
        $out = new Collection;
        foreach ($columns as $c) {
            $count = DB::table($c->table_name)->where($c->column_name, $id)->count();
            if ($count > 0) {
                $out->push((object) ['table' => $c->table_name, 'field' => $c->column_name, 'entries' => $count]);
            }
        }

        return $out;
    }
}
