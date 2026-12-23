<?php

use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoStoreWhenAuthenticated;
use App\Http\Middleware\RequireTwoFactor;
use App\Support\Fehlerseite;
use EduKSX\Core\Http\Middleware\SessionTimeout;
use EduKSX\Core\Http\Problem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Container hinter dem Proxy der Plattform
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            ContentSecurityPolicy::class,
            SessionTimeout::class,
            EnsureAccountActive::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            NoStoreWhenAuthenticated::class,
        ]);
        $middleware->alias(['zweiter-faktor' => RequireTwoFactor::class]);
        // Berichte des Browsers tragen kein CSRF-Token
        $middleware->preventRequestForgery(except: ['csp-bericht']);
        $middleware->redirectGuestsTo('/anmelden');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*') || $request->expectsJson());
        // Laravel merkt sich Eingaben für das Formular in der Sitzung; der KI-Schlüssel gehört dort nicht im Klartext hin
        $exceptions->dontFlash(['schluessel']);
        Problem::register($exceptions);
        $exceptions->respond(fn (Response $response, Throwable $e, Request $request): Response => Fehlerseite::render($response, $request));
    })->create();
