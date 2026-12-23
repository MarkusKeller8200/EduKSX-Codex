<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Ki\Zugang;
use App\Konten\Einladung;
use App\Konten\MeineDaten;
use App\Konten\ZweiterFaktor;
use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\LoginThrottle;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Auth\Totp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Eigenes Konto: Name, Passwort, zweiter Faktor. */
final class KontoController extends Controller
{
    public function __construct(private readonly ZweiterFaktor $secondFactor) {}

    public function show(Request $request): Response
    {
        $user = self::user($request);

        return Inertia::render('konto/konto', [
            'ki' => Zugang::of($request)?->shown(),
            'konto' => ['name' => $user->name, 'email' => $user->email, 'rolle' => User::ROLES[$user->role], 'zweiFaktor' => $user->hasTwoFactor()],
            'passkeys' => $user->hasTwoFactor() ? Passkeys::forOwner($user->id) : null,
            'sammlungen' => $user->publishers()->orderBy('name')->pluck('name')->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        self::user($request)->update($request->validate(['name' => ['required', 'string', 'max:120']]));

        return back()->with('status', 'Der Name ist gespeichert.');
    }

    /** «Meine Daten» als Datei */
    public function data(Request $request): JsonResponse
    {
        return MeineDaten::download(self::user($request));
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'confirmed', PasswordRules::rule()]]);
        $user = self::user($request);
        $user->forceFill(['password' => $data['password']])->save();
        Einladung::endSessions($user, $request->session()->getId());
        LocalLogin::log('password.changed', details: ['account' => $user->id]);

        return back()->with('status', 'Das Passwort ist geändert. Andere Sitzungen sind beendet.');
    }

    public function secondFactor(Request $request): Response
    {
        $user = self::user($request);
        $secret = $user->hasTwoFactor() ? null : $this->secondFactor->pending($user);

        return Inertia::render('konto/zwei-faktor', [
            'eingerichtet' => $user->hasTwoFactor(), 'pflicht' => $user->isEditor(),
            'schluessel' => $secret === null ? null : trim(chunk_split($secret, 4, ' ')),
            'uri' => $secret === null ? null : Totp::uri($secret, $user->email),
            'codes' => $request->session()->get('codes'), 'verbleibend' => count($user->two_factor_recovery_codes ?? []),
        ]);
    }

    public function confirmSecondFactor(Request $request): RedirectResponse
    {
        $user = self::user($request);
        $codes = $this->attempt($request, $user, fn (string $code): ?array => $this->secondFactor->confirm($user, $code));
        StepUp::confirmed($request);

        return redirect()->route('konto.zwei-faktor')->with('codes', $codes)->with('status', 'Der zweite Faktor ist eingerichtet. Bitte die Wiederherstellungscodes sicher aufbewahren.');
    }

    public function renewCodes(Request $request): RedirectResponse
    {
        $user = self::user($request);
        $codes = $this->attempt($request, $user, fn (string $code): ?array => $this->secondFactor->check($user, $code) ? $this->secondFactor->renewCodes($user) : null);

        return redirect()->route('konto.zwei-faktor')->with('codes', $codes)->with('status', 'Neue Wiederherstellungscodes sind erzeugt, die bisherigen gelten nicht mehr.');
    }

    /**
     * @param  callable(string): (list<string>|null)  $try
     * @return list<string>
     */
    private function attempt(Request $request, User $user, callable $try): array
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $key = "code:{$user->id}";
        $seconds = LoginThrottle::blockedFor($key, $request->ip());
        if ($seconds > 0) {
            throw ValidationException::withMessages(['code' => "Zu viele Versuche. Bitte in {$seconds} Sekunden nochmals."]);
        }
        $codes = $try($data['code']);
        if ($codes === null) {
            LoginThrottle::hit($key, $request->ip());

            throw ValidationException::withMessages(['code' => 'Der Code stimmt nicht. Bitte die Uhrzeit des Geräts prüfen und den aktuellen Code eingeben.']);
        }

        return $codes;
    }

    private static function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
