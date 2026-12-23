<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Konten\Einladung;
use App\Konten\MeineDaten;
use App\Konten\ZweiterFaktor;
use App\Models\Publisher;
use App\Models\User;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Konten verwalten: anlegen, Rolle und Zuteilung, sperren, zweiten Faktor zurücksetzen (MV1). */
final class KontenController extends Controller
{
    public function __construct(private readonly Einladung $invitation) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/konten', [
            'konten' => User::query()->with('publishers')->orderBy('name')->get()->map(fn (User $u): array => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'is_active' => $u->is_active, 'zweiFaktor' => $u->hasTwoFactor(),
                'zuletzt' => $u->last_login_at?->format('d.m.Y'), 'publishers' => $u->publishers->pluck('publisher_key')->all(),
            ])->all(),
            'rollen' => User::ROLES,
            'organisationen' => Publisher::query()->where('level', 'municipal')->whereNull('deleted_at')->orderBy('name')->get(['publisher_key', 'name'])->map->only(['publisher_key', 'name'])->all(),
            'link' => $request->session()->get('einladung'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $user = DB::transaction(function () use ($data): User {
            // Zufälliges Passwort: Anmelden geht erst, wenn die Person über die Einladung ein eigenes setzt
            $user = User::query()->create([...array_intersect_key($data, ['name' => 1, 'email' => 1, 'role' => 1]), 'password' => Str::random(60)]);
            $this->assign($user, $data['publishers']);

            return $user;
        });
        SecurityLog::record('account.created', details: ['account' => $user->id, 'role' => $user->role]);

        return $this->invited($user);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        DB::transaction(function () use ($user, $data): void {
            // Reihenfolge der Sperren immer gleich, damit zwei gleichzeitige Änderungen nicht die letzte Administration entfernen
            User::query()->where('role', 'admin')->orderBy('id')->lockForUpdate()->get(['id']);
            if (($data['role'] !== 'admin' || ! $data['is_active']) && $user->isAdmin() && User::query()->where('role', 'admin')->where('is_active', true)->whereKeyNot($user->id)->doesntExist()) {
                throw ValidationException::withMessages(['role' => 'Es braucht mindestens ein aktives Konto mit der Rolle Administration.']);
            }
            $user->update(array_diff_key($data, ['publishers' => 1]));
            $this->assign($user, $data['publishers']);
        });
        if ($user->wasChanged(['role', 'is_active', 'email'])) {
            Einladung::endSessions($user, $request->user()?->is($user) ? $request->session()->getId() : null);
        }
        SecurityLog::record($user->is_active ? 'account.updated' : 'account.deactivated', details: ['account' => $user->id, 'role' => $user->role]);

        return back()->with('status', "Das Konto «{$user->name}» ist gespeichert.");
    }

    /** Auskunft für eine schriftliche Anfrage */
    public function data(User $user): JsonResponse
    {
        return MeineDaten::download($user);
    }

    public function invite(User $user): RedirectResponse
    {
        abort_unless($user->is_active, 409);
        SecurityLog::record('account.invited', details: ['account' => $user->id]);

        return $this->invited($user);
    }

    public function resetSecondFactor(User $user, ZweiterFaktor $secondFactor): RedirectResponse
    {
        $secondFactor->reset($user);
        Einladung::endSessions($user);

        return back()->with('status', "Der zweite Faktor von «{$user->name}» ist zurückgesetzt. Er wird bei der nächsten Anmeldung neu eingerichtet.");
    }

    private function invited(User $user): RedirectResponse
    {
        $link = $this->invitation->send($user);
        $response = redirect()->route('admin.konten');

        return $link === null
            ? $response->with('status', "Die Einladung an «{$user->name}» ist verschickt.")
            : $response->with('einladung', ['name' => $user->name, 'link' => $link]);
    }

    /** @param  list<string>  $keys */
    private function assign(User $user, array $keys): void
    {
        $user->publishers()->sync($user->role === 'editor' ? Publisher::query()->whereIn('publisher_key', $keys)->pluck('id')->all() : []);
    }

    /** @return array{name: string, email: string, role: string, is_active: bool, publishers: list<string>} */
    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['email' => Str::lower((string) $request->string('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'is_active' => ['boolean'],
            'publishers' => ['array'], 'publishers.*' => ['string', Rule::exists('publishers', 'publisher_key')],
        ]);

        return ['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'is_active' => $request->boolean('is_active', true), 'publishers' => array_values($data['publishers'] ?? [])];
    }
}
