<?php

namespace App\Support;

use App\Models\User;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Erasure\ErasureRegister;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Settings\Settings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Löschfristen (#39, docs/DATENSCHUTZ.md Abschnitt 2). Gelöscht wird erst, wenn die Administration es einschaltet; bis
 * dahin zeigt derselbe Lauf nur, was er löschen würde. Sicherheits- und Mail-Protokoll räumt der Core selbst auf.
 */
final class Loeschfristen
{
    public const SETTING = 'loeschfristen.aktiv';

    /** Verlauf mit Personendaten im Inhalt: wird ganz gelöscht, sonst nur der Name */
    private const PERSONAL = ['users', 'data_corrections', 'data_review_invitations', 'change_notification_recipients'];

    public function __construct(private readonly Settings $settings) {}

    public function active(): bool
    {
        return $this->settings->enabled(self::SETTING);
    }

    /** @return list<array{was: string, frist: string, anzahl: int}> */
    public function run(bool $dry): array
    {
        $months = fn (string $key): int => $this->settings->int("loeschfristen.{$key}");
        $accounts = $months('konten_monate');
        $campaigns = $months('angaben_monate');
        $imports = $months('importe_monate');
        $history = $months('verlauf_monate');
        $closed = DB::table('data_review_campaigns')->where('ends_on', '<', now()->subMonths($campaigns)->toDateString())->select('id');
        $delete = fn (string $what, string $period, Builder $query): array => ['was' => $what, 'frist' => $period, 'anzahl' => $dry ? $query->count() : $query->delete()];
        $clear = fn (string $what, string $period, Builder $query, array $values): array => ['was' => $what, 'frist' => $period, 'anzahl' => $dry ? $query->count() : $query->update($values)];

        return [
            ['was' => 'Gesperrte Konten', 'frist' => "{$accounts} Monate nach der Sperre", 'anzahl' => $this->accounts($accounts, $dry)],
            $delete('Verfallene Einladungen zu Konten', '30 Tage', DB::table('invitation_tokens')->where('created_at', '<', now()->subDays(30))),
            $delete('Verfallene Links für neue Passwörter', '1 Tag', DB::table('password_reset_tokens')->where('created_at', '<', now()->subDay())),
            $delete('Korrekturen aus «Angaben prüfen», entschieden', "{$campaigns} Monate nach der Kampagne", DB::table('data_corrections')->where('status', '<>', 'proposed')
                ->whereIn('invitation_id', DB::table('data_review_invitations')->whereIn('campaign_id', $closed)->select('id'))),
            $clear('Adressen in Einladungen «Angaben prüfen»', "{$campaigns} Monate nach der Kampagne", DB::table('data_review_invitations')->whereIn('campaign_id', $closed)->whereNotNull('recipient_email'), ['recipient_email' => null]),
            $clear('Inhalt alter Lieferungen (das Protokoll bleibt)', "{$imports} Monate", DB::table('content_import_items')->whereNotNull('payload')
                ->whereIn('content_import_id', DB::table('content_imports')->where('created_at', '<', now()->subMonths($imports))->select('id')), ['payload' => null]),
            $delete('Erledigtes im Eingangskorb (Erlass und Datei bleiben)', '30 Tage', DB::table('intake_documents')->where('status', 'filed')->where('decided_at', '<', now()->subDays(30))),
            $delete('Verlauf zu Konten, Korrekturen und Empfängern', "{$history} Monate", DB::table('data_changes')->where('occurred_at', '<', now()->subMonths($history))->whereIn('subject_type', self::PERSONAL)),
            $clear('Namen im Verlauf der Inhalte (die Änderung bleibt)', "{$history} Monate", DB::table('data_changes')->where('occurred_at', '<', now()->subMonths($history))->whereNotIn('subject_type', self::PERSONAL)
                ->where(fn (Builder $q) => $q->whereNotNull('actor_id')->orWhereNotNull('actor_label')), ['actor_id' => null, 'actor_label' => null]),
            $delete('Verlauf der Dienstkonten', "{$history} Monate", DB::table('service_account_audit')->where('created_at', '<', now()->subMonths($history))),
            $delete('Fehlgeschlagene Aufträge', '30 Tage', DB::table('failed_jobs')->where('failed_at', '<', now()->subDays(30))),
        ];
    }

    /** Konten, die lange gesperrt sind. Im Verlauf steht danach «gelöschtes Konto». */
    private function accounts(int $months, bool $dry): int
    {
        $users = User::query()->where('is_active', false)->where('updated_at', '<', now()->subMonths($months))->get();
        foreach ($dry ? [] : $users as $user) {
            DB::transaction(function () use ($user): void {
                if (ErasureRegister::enabled()) {
                    ErasureRegister::record('account', $user->id, 'retention');
                }
                Passkeys::forgetAccount($user->id);
                DB::table('sessions')->where('user_id', $user->id)->delete();
                DB::table('invitation_tokens')->where('email', $user->email)->delete();
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                $user->delete();
                DataChanges::forget($user->id);
                SecurityLog::record('account.deleted', details: ['account' => $user->id, 'reason' => 'retention']);
            });
        }

        return $users->count();
    }
}
