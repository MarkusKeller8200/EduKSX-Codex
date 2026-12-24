<?php

namespace App\Angaben;

use App\Mail\AngabenPruefen;
use App\Models\Kampagne;
use App\Models\Pruefeinladung;
use EduKSX\Core\Mail\MailConnections;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Stellt PIN aus und verschickt sie per E-Mail oder als Brief zum Drucken; Adresse und PIN gehen getrennt. */
final class Versand
{
    /** So viele je Aufruf: Der Hash eines PIN braucht absichtlich Rechenzeit */
    public const BATCH = 25;

    /** Einladung für jeden Schulträger der Auswahl, dessen Verwaltung bekannt ist; ohne Funktionsadresse per Brief */
    public static function prepare(Kampagne $campaign): int
    {
        return DB::transaction(function () use ($campaign): int {
            $owners = Traeger::selected($campaign->selection);
            foreach ($owners as $owner) {
                $email = $owner->email();
                $campaign->invitations()->create([
                    $owner->isCommunity() ? 'school_community_id' : 'municipality_id' => $owner->row->id, 'recipient_email' => $email, 'channel' => $email === null ? 'letter' : 'email',
                    'pin_hash' => '', 'pin_expires_at' => "{$campaign->ends_on} 23:59:59", 'status' => 'prepared',
                ]);
            }

            return $owners->count();
        });
    }

    /** @return array{sent: int, failed: int} */
    public static function mails(Kampagne $campaign): array
    {
        abort_unless(MailConnections::configured(), 409);
        $result = ['sent' => 0, 'failed' => 0];
        foreach ($campaign->invitations()->where('channel', 'email')->where('status', 'prepared')->limit(self::BATCH)->get() as $invitation) {
            $result[self::mail($invitation) ? 'sent' : 'failed']++;
        }

        return $result;
    }

    /** Zwei Nachrichten: zuerst die Adresse, dann der PIN. Scheitert der Versand, kommt die Einladung zu den Briefen. */
    public static function mail(Pruefeinladung $invitation): bool
    {
        $owner = Traeger::of($invitation);
        $pin = Pin::issue($invitation);
        try {
            Mail::to((string) $invitation->recipient_email)->send(new AngabenPruefen($owner->name(), $invitation->campaign));
            Mail::to((string) $invitation->recipient_email)->send(new AngabenPruefen($owner->name(), $invitation->campaign, $pin));

            return true;
        } catch (Throwable $e) {
            report($e);
            $invitation->update(['status' => 'prepared', 'channel' => 'letter', 'pin_prefix' => null, 'pin_hash' => '', 'sent_at' => null]);

            return false;
        }
    }

    /**
     * Nächste Briefe mit neuem PIN. Der PIN steht nur in dieser Antwort.
     *
     * @return list<array{name: string, adresse: list<string>, pin: string}>
     */
    public static function letters(Kampagne $campaign, ?Pruefeinladung $only = null): array
    {
        $invitations = $only !== null ? [$only] : $campaign->invitations()->where('status', 'prepared')->limit(self::BATCH)
            ->when(MailConnections::configured(), fn ($q) => $q->where('channel', 'letter'))->get()->all();

        return array_values(array_map(function (Pruefeinladung $invitation): array {
            $owner = Traeger::of($invitation);
            $site = $owner->administrations()->first();
            $invitation->update(['channel' => 'letter']);

            return ['name' => $owner->name(), 'pin' => Pin::issue($invitation), 'adresse' => $site === null ? [] : array_values(array_filter([$site->authority_name, $site->street, trim("{$site->postal_code} {$site->locality}")], fn (?string $l): bool => filled($l)))];
        }, $invitations));
    }
}
