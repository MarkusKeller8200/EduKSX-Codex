<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AppVersion;
use App\Support\Bereiche;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            // Stand der Inhalte, Teil der Adresse unter /daten
            'stand' => Bereiche::revision(),
            'auth' => [
                'user' => $user?->only(['id', 'name', 'email', 'role']),
                // Nur für die Anzeige; geprüft wird immer auf dem Server
                'can' => [
                    'edit' => Gate::allows('content.edit'),
                    'editShared' => Gate::allows('shared_content.edit'),
                    'administration' => Gate::allows('administration.access'),
                ],
                'publishers' => $user !== null && ! $user->mayEditShared() ? $user->publishers()->pluck('publishers.publisher_key')->all() : [],
            ],
            'appVersion' => AppVersion::info(),
            'links' => [
                'quellcode' => AppVersion::sourceUrl(),
                'repository' => (string) config('codex.source_url'),
                'pages' => (string) config('codex.pages_url'),
                'support' => (string) config('codex.support_url'),
                'datenlizenz' => config('codex.data_license'),
            ],
            'ki' => app(Settings::class)->enabled('ki.aktiv'),
            'karte' => ['kacheln' => (string) config('codex.map_tiles')],
            'flash' => ['status' => fn () => $request->hasSession() ? $request->session()->get('status') : null],
        ];
    }
}
