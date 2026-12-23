<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Konten\Einladung;
use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Mail\MailConnections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Passwort vergessen und Passwort setzen (auch beim ersten Mal, über die Einladung). */
final class PasswortController extends Controller
{
    public function request(): Response
    {
        abort_unless(MailConnections::configured(), 404);

        return Inertia::render('konto/passwort-vergessen');
    }

    public function send(Request $request): RedirectResponse
    {
        abort_unless(MailConnections::configured(), 404);
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $email = Str::lower($data['email']);
        if (User::query()->where('email', $email)->where('is_active', true)->exists()) {
            // Nach der Antwort, damit die Dauer nicht verrät, ob es das Konto gibt
            defer(function () use ($email): void {
                try {
                    Password::sendResetLink(['email' => $email]);
                } catch (Throwable $e) {
                    report($e);
                }
            });
        }

        // Dieselbe Antwort mit und ohne Konto
        return back()->with('status', 'Falls ein Konto mit dieser Adresse besteht, ist ein Link unterwegs. Er gilt 60 Minuten.');
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('konto/passwort-setzen', ['token' => $token, 'email' => (string) $request->query('email'), 'einladung' => $request->boolean('einladung')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'], 'email' => ['required', 'email'], 'einladung' => ['boolean'],
            'password' => ['required', 'confirmed', PasswordRules::rule()],
        ]);
        $status = Password::broker($request->boolean('einladung') ? 'einladungen' : 'users')->reset(
            ['email' => Str::lower($data['email']), 'token' => $data['token'], 'password' => $data['password'], 'password_confirmation' => $data['password'], 'is_active' => true],
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => null])->save();
                Einladung::endSessions($user);
                LocalLogin::log('password.reset', details: ['account' => $user->id]);
            },
        );
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['password' => 'Der Link ist ungültig oder abgelaufen. Bitte einen neuen anfordern.']);
        }

        return redirect()->route('login')->with('status', 'Das Passwort ist gesetzt. Sie können sich jetzt anmelden.');
    }
}
