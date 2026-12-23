<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Konten\ZweiterFaktor;
use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\LoginThrottle;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Mail\MailConnections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Anmeldung mit Passwort und zweitem Faktor (CX2). Konten legt die Administration an, keine Selbstregistrierung. */
final class AnmeldungController extends Controller
{
    /** Zeit für den zweiten Schritt */
    private const PENDING_SECONDS = 600;

    public function __construct(private readonly ZweiterFaktor $secondFactor) {}

    public function create(): Response
    {
        return Inertia::render('konto/anmelden', ['passwortVergessen' => MailConnections::configured()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190'], 'password' => ['required', 'string', 'max:1000']]);
        $email = Str::lower($data['email']);
        $this->assertNotBlocked($email, $request, 'email');

        $user = User::query()->where('email', $email)->first();
        // Ohne Konto gleich lange rechnen: Die Antwortzeit verrät nicht, ob es das Konto gibt
        $valid = Hash::check($data['password'], $user->password ?? self::dummyHash());
        if ($user === null || ! $valid || ! $user->is_active) {
            LoginThrottle::hit($email, $request->ip());
            LocalLogin::log('login.failed', details: $user === null ? [] : ['account' => $user->id]);

            throw ValidationException::withMessages(['email' => 'E-Mail oder Passwort stimmt nicht.']);
        }
        LoginThrottle::clear($email, $request->ip());
        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put('anmeldung', ['id' => $user->id, 'am' => now()->getTimestamp()]);

            return redirect()->route('anmelden.code');
        }

        return $this->signIn($request, $user, redirect()->intended($user->isEditor() ? '/konto/zwei-faktor' : '/'));
    }

    public function code(Request $request): Response|RedirectResponse
    {
        $user = $this->pending($request);

        return $user === null ? redirect()->route('login') : Inertia::render('konto/code', ['konto' => $user->email]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $this->pending($request);
        if ($user === null) {
            return redirect()->route('login');
        }
        $key = "code:{$user->id}";
        $this->assertNotBlocked($key, $request, 'code');
        if (! $this->secondFactor->check($user, $data['code'])) {
            LoginThrottle::hit($key, $request->ip());
            LocalLogin::log('login.failed', details: ['account' => $user->id, 'step' => 'code']);

            throw ValidationException::withMessages(['code' => 'Der Code stimmt nicht.']);
        }
        LoginThrottle::clear($key, $request->ip());
        $response = $this->signIn($request, $user, redirect()->intended($user->isEditor() ? '/redaktion' : '/'));
        StepUp::confirmed($request);

        return $response;
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function signIn(Request $request, User $user, RedirectResponse $response): RedirectResponse
    {
        $request->session()->forget('anmeldung');
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        LocalLogin::log('login.succeeded', details: ['account' => $user->id]);

        return $response;
    }

    private function pending(Request $request): ?User
    {
        $pending = $request->session()->get('anmeldung');
        if (! is_array($pending) || $pending['am'] < now()->getTimestamp() - self::PENDING_SECONDS) {
            return null;
        }

        return User::query()->where('is_active', true)->whereKey($pending['id'])->first();
    }

    private function assertNotBlocked(string $key, Request $request, string $field): void
    {
        $seconds = LoginThrottle::blockedFor($key, $request->ip());
        if ($seconds > 0) {
            LocalLogin::log('login.locked');

            throw ValidationException::withMessages([$field => "Zu viele Versuche. Bitte in {$seconds} Sekunden nochmals."]);
        }
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(Str::random(20));
    }
}
