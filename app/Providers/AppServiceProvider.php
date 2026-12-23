<?php

namespace App\Providers;

use App\Database\PostgresSchema;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Models\User;
use App\Support\Datenklassen;
use Carbon\CarbonImmutable;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Http\SearchIndex;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Password::defaults(fn (): Password => PasswordRules::rule());

        // Schema «codex» anlegen, falls es fehlt (DB-Standard E2); auch für schon offene Verbindungen
        Event::listen(fn (ConnectionEstablished $event) => PostgresSchema::ensureFor($event->connection));
        foreach (DB::getConnections() as $connection) {
            // erst mit der ersten Abfrage: Sonst entstünde hier eine Verbindung, auch beim Bau des Images ohne Datenbank
            $connection->beforeExecuting(fn (string $sql, array $bindings, Connection $db) => PostgresSchema::ensureFor($db));
        }

        // Kopfzeile erst nach den Kopfzeilen von eduksx/core vervollständigen
        Event::listen(fn (RequestHandled $event) => ContentSecurityPolicy::finalize($event->response));
        SearchIndex::when(fn (): bool => (bool) config('codex.search_engines'));

        Datenklassen::register();

        // Rechte (CX2, MV1): geprüft wird immer auf dem Server
        Gate::define('content.edit', fn (User $user): bool => $user->isEditor() && $user->hasTwoFactor());
        Gate::define('shared_content.edit', fn (User $user): bool => $user->mayEditShared() && $user->hasTwoFactor());
        Gate::define('publisher.edit', fn (User $user, string $publisherId): bool => $user->hasTwoFactor() && $user->mayEditPublisher($publisherId));
        Gate::define('administration.access', fn (User $user): bool => $user->isAdmin() && $user->hasTwoFactor());

        ResetPassword::toMailUsing(fn (User $user, string $token): MailMessage => (new MailMessage)->subject('EduKSX-Codex: Passwort zurücksetzen')->greeting('Guten Tag')
            ->line('Für dieses Konto wurde ein neues Passwort verlangt. Der Link gilt 60 Minuten.')
            ->action('Neues Passwort setzen', route('passwort.setzen', ['token' => $token, 'email' => $user->email]))
            ->line('Haben Sie das nicht verlangt, ist nichts zu tun.')->salutation('EduKSX-Codex'));

        $ip = fn (Request $request): string => hash('xxh128', (string) config('app.key').$request->ip());
        $person = fn (Request $request): string => hash('xxh128', (string) config('app.key').($request->user()?->getAuthIdentifier() ?? $request->session()->getId()));
        RateLimiter::for('anmeldung', fn (Request $request) => Limit::perMinute(10)->by('anmeldung:'.$ip($request)));
        RateLimiter::for('pin', fn (Request $request) => Limit::perMinute(10)->by('pin:'.$ip($request)));
        RateLimiter::for('csp-bericht', fn (Request $request) => Limit::perMinute(30)->by('csp:'.$ip($request)));
        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute(60)->by('mcp:'.$ip($request)));
        RateLimiter::for('suche', fn (Request $request) => Limit::perMinute(60)->by('suche:'.$ip($request)));
        // Eine Schule teilt sich oft eine Adresse: je Konto oder Sitzung eng, je Adresse weiter
        RateLimiter::for('ki', fn (Request $request) => [Limit::perMinute(6)->by('ki:'.$person($request)), Limit::perMinute(40)->by('ki-ip:'.$ip($request)), Limit::perDay(1000)->by('ki-tag:'.$ip($request))]);
        RateLimiter::for('ki-schluessel', fn (Request $request) => [Limit::perMinute(8)->by('ki-schluessel:'.$person($request)), Limit::perMinute(30)->by('ki-schluessel-ip:'.$ip($request)), Limit::perDay(300)->by('ki-schluessel-tag:'.$ip($request))]);
        RateLimiter::for('pdf', fn (Request $request) => Limit::perMinute(60)->by('pdf:'.$ip($request)));
    }
}
