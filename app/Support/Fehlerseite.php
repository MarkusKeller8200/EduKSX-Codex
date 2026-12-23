<?php

namespace App\Support;

use EduKSX\Core\RequestId;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fehlerseiten in der Anwendung statt der englischen Standardseite des Frameworks (#53). Serverfehler, Wartung und
 * eingebettete Seiten nehmen die eigenständigen Vorlagen unter resources/views/errors.
 */
final class Fehlerseite
{
    /** @var array<int, array{0: string, 1: string}> */
    private const TEXTS = [
        403 => ['Kein Zugriff', 'Für diese Seite fehlt Ihrem Konto das nötige Recht.'],
        404 => ['Seite nicht gefunden', 'Diese Seite gibt es nicht oder nicht mehr.'],
        405 => ['So nicht erreichbar', 'Diese Adresse lässt sich nicht direkt öffnen.'],
        419 => ['Seite abgelaufen', 'Die Seite war zu lange offen. Bitte neu laden und nochmals versuchen.'],
        429 => ['Zu viele Anfragen', 'Bitte einen Moment warten und dann nochmals versuchen.'],
        503 => ['Wartung', 'EduKSX-Codex wird gerade aktualisiert und ist gleich wieder da.'],
    ];

    /** @return array{0: string, 1: string} Titel und Text */
    public static function text(int $status): array
    {
        return self::TEXTS[$status] ?? ($status >= 500
            ? ['Etwas ist schiefgelaufen', 'Ein unerwarteter Fehler ist aufgetreten. Er steht im Protokoll.']
            : ['Das hat nicht geklappt', 'Die Anfrage liess sich nicht ausführen.']);
    }

    public static function render(Response $response, Request $request): Response
    {
        $status = $response->getStatusCode();
        // Ohne Middleware «web» (keine Route) fehlen Sitzung und Nonce
        if ($request->is('api/*', 'einbettung/*', 'vorschau/*', 'daten/*') || ! $request->hasSession() || ($request->expectsJson() && ! $request->hasHeader('X-Inertia'))) {
            return $response;
        }
        // Abgelaufenes Formular: zurück auf die Seite, damit die Eingaben stehen bleiben
        if ($status === 419 && $request->hasHeader('X-Inertia')) {
            return back()->withErrors(['sitzung' => self::text(419)[1]]);
        }
        if (! in_array($status, [403, 404, 429], true)) {
            return $response;
        }
        [$title, $text] = self::text($status);
        $page = Inertia::render('fehler', ['status' => $status, 'titel' => $title, 'text' => $text, 'nummer' => RequestId::forRequest($request)])
            ->toResponse($request)->setStatusCode($status);
        if ($response->headers->has('Retry-After')) {
            $page->headers->set('Retry-After', (string) $response->headers->get('Retry-After'));
        }

        return $page;
    }
}
