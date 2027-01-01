<?php

namespace App\Konten;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Sitzung nach geprüfter Anmeldung beginnen: neue Kennung, Zeitpunkt am Konto. */
final class Sitzung
{
    public static function start(Request $request, User $user): void
    {
        $request->session()->forget('anmeldung');
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
    }

    /** Meldung bei zu vielen Fehlversuchen; die Kontosperre des Core dauert 15 Minuten. */
    public static function zuVieleVersuche(int $seconds): string
    {
        return 'Zu viele Versuche. Bitte in '.($seconds > 120 ? (int) ceil($seconds / 60).' Minuten' : "{$seconds} Sekunden").' nochmals.';
    }
}
