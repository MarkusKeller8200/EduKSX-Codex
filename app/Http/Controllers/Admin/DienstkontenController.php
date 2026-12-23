<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Service\ServiceAccount;
use EduKSX\Core\Service\ServiceAccounts;
use EduKSX\Core\Service\ServiceAccountToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Dienstkonten für die Schnittstelle, z. B. für die Recherche: liefern nur Entwürfe. */
final class DienstkontenController extends Controller
{
    private const MAX_DAYS = 365;

    public function __construct(private readonly ServiceAccounts $accounts) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/dienstkonten', [
            'konten' => ServiceAccount::query()->with('tokens')->orderBy('name')->get()->map(fn (ServiceAccount $a): array => [
                'id' => $a->id, 'name' => $a->name, 'purpose' => $a->purpose, 'aktiv' => $a->status === 'active', 'scopes' => ServiceAccounts::current($a->scopes),
                'schluessel' => $a->tokens->sortByDesc('created_at')->map(fn (ServiceAccountToken $t): array => [
                    'id' => $t->id, 'name' => $t->name, 'anfang' => ServiceAccounts::prefix().$t->prefix, 'bis' => $t->expires_at->toDateString(),
                    'zuletzt' => $t->last_used_at?->toDateString(), 'gueltig' => $t->isUsable(),
                ])->values()->all(),
            ])->all(),
            'rechte' => ServiceAccounts::scopes(), 'maxTage' => self::MAX_DAYS, 'neu' => $request->session()->get('schluessel'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'], 'purpose' => ['required', 'string', 'max:255'],
            'scopes' => ['required', 'array', 'min:1'], 'scopes.*' => [Rule::in(array_keys(ServiceAccounts::scopes()))],
        ]);
        $this->accounts->create($this->actor($request), $data['name'], $data['purpose'], array_values($data['scopes']));

        return back()->with('status', 'Das Dienstkonto ist angelegt. Es braucht noch einen Schlüssel.');
    }

    public function status(Request $request, ServiceAccount $account): RedirectResponse
    {
        $active = $request->boolean('aktiv');
        $this->accounts->setStatus($this->actor($request), $account, $active);

        return back()->with('status', $active ? 'Das Dienstkonto ist entsperrt.' : 'Das Dienstkonto ist gesperrt, seine Schlüssel gelten nicht mehr.');
    }

    public function token(Request $request, ServiceAccount $account): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'days' => ['required', 'integer', 'min:1', 'max:'.self::MAX_DAYS]]);
        $plain = $this->accounts->createToken($this->actor($request), $account, $data['name'], (int) $data['days'])['plain'];

        return back()->with('schluessel', $plain);
    }

    public function revoke(Request $request, ServiceAccountToken $token): RedirectResponse
    {
        $this->accounts->revokeToken($this->actor($request), $token);

        return back()->with('status', 'Der Schlüssel ist widerrufen.');
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
