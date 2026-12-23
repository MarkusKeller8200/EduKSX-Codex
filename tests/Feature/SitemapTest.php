<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class SitemapTest extends TestCase
{
    /** Seitenverzeichnis vollständig (S7): jede Seite ohne Platzhalter ist verlinkt oder hier begründet ausgenommen. */
    public function test_seitenverzeichnis_ist_vollstaendig(): void
    {
        $without = [
            'sitemap', // die Seite selbst
            'anmelden/code', 'konto/zwei-faktor', 'konto/passkeys/bestaetigen', 'konto/meine-daten', 'passwort-vergessen', // Schritte der Anmeldung
            'redaktion/inhalte/{liste}',
        ];
        $source = (string) file_get_contents(resource_path('js/pages/info/sitemap.tsx'));
        $urls = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $r): bool => in_array('GET', $r->methods(), true) && in_array('web', $r->gatherMiddleware(), true) && str_starts_with($r->getActionName(), 'App\\') || $r->getName() === 'api.docs')
            ->map(fn (RoutingRoute $r): string => (string) preg_replace('#/?\{\w+\?\}#', '', $r->uri()))
            ->reject(fn (string $uri): bool => str_contains($uri, '{') || in_array($uri, $without, true) || preg_match('/\.\w+$/', $uri) === 1)
            ->map(fn (string $uri): string => '/'.ltrim($uri, '/'))
            ->unique();
        $this->assertGreaterThan(30, $urls->count());
        $this->assertSame([], $urls->reject(fn (string $url): bool => str_contains($source, "'{$url}'"))->values()->all());
    }
}
