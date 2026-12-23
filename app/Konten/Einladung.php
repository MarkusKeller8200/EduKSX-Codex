<?php

namespace App\Konten;

use App\Models\User;
use App\Notifications\KontoEingeladen;
use EduKSX\Core\Mail\MailConnections;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/** Link, mit dem ein neues Konto sein Passwort setzt: per E-Mail, sonst zum persönlichen Weitergeben. */
final class Einladung
{
    /** @return string|null Link, wenn keine E-Mail verschickt werden kann */
    public function send(User $user): ?string
    {
        $link = $this->link($user);
        if (! MailConnections::configured()) {
            return $link;
        }
        $user->notify(new KontoEingeladen($link));

        return null;
    }

    public function link(User $user): string
    {
        /** @var PasswordBroker $broker */
        $broker = Password::broker('einladungen');

        return route('passwort.setzen', ['token' => $broker->createToken($user), 'email' => $user->email, 'einladung' => 1]);
    }

    /** Alle Sitzungen des Kontos beenden (neues Passwort, Sperre, neue Rolle). */
    public static function endSessions(User $user, ?string $except = null): void
    {
        DB::table('sessions')->where('user_id', $user->id)->when($except, fn ($q) => $q->where('id', '<>', $except))->delete();
    }
}
