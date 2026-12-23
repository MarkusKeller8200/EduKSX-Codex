<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BestandTestCase;

final class SeitenTest extends BestandTestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function pages(): iterable
    {
        yield from [
            'Übersicht' => ['/', 'uebersicht'], 'Vergleich' => ['/vergleich', 'vergleich'], 'Herkunft' => ['/herkunft', 'herkunft'],
            'Rechtsgrundlagen' => ['/rechtsgrundlagen', 'rechtsgrundlagen'], 'Hierarchien' => ['/hierarchie', 'hierarchie'], 'Texte' => ['/texte', 'texte'],
            'Text' => ['/text/412.100', 'text'], 'Änderungen' => ['/aenderungen', 'aenderungen'], 'Änderungen je Organisation' => ['/aenderungen/ps-truellikon/12', 'aenderungen'],
            'Praxis' => ['/praxis', 'praxis'], 'Wegweiser' => ['/wegweiser/ps-truellikon', 'wegweiser'], 'Abgleich' => ['/abgleich', 'abgleich'],
            'Gemeinden' => ['/gemeinden', 'gemeinden'], 'Bezirk' => ['/bezirk/Bülach', 'bezirk'], 'Schulgemeinden' => ['/schulgemeinden', 'schulgemeinden'],
            'Organisation' => ['/org/ps-truellikon', 'organisation'], 'Standorte' => ['/standorte', 'standorte'], 'Schulträger' => ['/schultraeger', 'schultraeger'],
            'Matrix' => ['/matrix', 'matrix'], 'Pflicht' => ['/pflicht/ps-truellikon', 'pflicht'], 'Leitfaden' => ['/grundlagen', 'grundlagen'],
            'Hilfe' => ['/hilfe', 'info/text'], 'Impressum' => ['/impressum', 'info/impressum'], 'Datenschutz' => ['/datenschutz', 'info/text'],
            'Versionen' => ['/versionen', 'info/versionen'], 'Entwickler' => ['/entwickler', 'info/entwickler'], 'Seitenverzeichnis' => ['/sitemap', 'info/sitemap'],
        ];
    }

    #[DataProvider('pages')]
    public function test_oeffentliche_seite(string $url, string $component): void
    {
        $this->get($url)->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component($component));
    }

    public function test_unbekannte_adressen(): void
    {
        foreach (['/org/gibt-es-nicht', '/bezirk/Nirgends', '/text/999.999', '/daten/gibt-es-nicht', '/embed/gibt-es-nicht', '/demo/gibt-es-nicht'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    /** Seitenverzeichnis vollständig (S7): jede Seite ohne Platzhalter ist verlinkt oder hier begründet ausgenommen. */
    public function test_seitenverzeichnis_ist_vollstaendig(): void
    {
        $without = [
            'sitemap', // die Seite selbst
            'anmelden/code', 'konto/zwei-faktor', 'passwort-vergessen', // Schritte der Anmeldung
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

    public function test_empfaenger_nur_fuer_die_redaktion(): void
    {
        $this->put('/redaktion/empfaenger/ps-truellikon/school_board', [])->assertRedirect('/anmelden');
        $this->actingAs(User::factory()->editor()->create())
            ->putJson('/redaktion/empfaenger/ps-truellikon/school_administration', ['aktiv' => true, 'email' => 'verwaltung@schule.example', 'anlass' => 'all'])->assertNoContent();
        $this->assertStringContainsString('verwaltung@schule.example', (string) $this->get('/aenderungen/ps-truellikon')->getContent());
        auth()->logout();
        foreach (['/aenderungen/ps-truellikon', '/daten/orgs', '/api/v1/publishers/ps-truellikon'] as $url) {
            $this->assertStringNotContainsString('verwaltung@schule.example', (string) $this->get($url)->getContent());
        }
    }

    public function test_relevanz_und_pruefliste(): void
    {
        $user = User::factory()->editor()->create();
        $this->actingAs($user);
        $document = DB::table('mandatory_documents')->whereNull('deleted_at')->value('document_key');
        $url = '/redaktion/relevanz/ps-truellikon/'.rawurlencode((string) $document);
        $this->putJson($url, ['keine_relevanz' => true])->assertJsonValidationErrors('grund');
        $this->putJson($url, ['keine_relevanz' => true, 'grund' => 'does_not_exist'])->assertNoContent();
        $this->assertDatabaseHas('mandatory_document_assessments', ['is_relevant' => false, 'reason' => 'does_not_exist', 'decided_by_id' => $user->id]);
        $this->putJson($url, ['keine_relevanz' => false])->assertNoContent();
        $this->putJson('/redaktion/pruefliste/ps-truellikon', ['erlass' => 'gibt-es-nicht', 'fassung' => '1', 'titel' => 'X', 'geprueft' => true])->assertNotFound();
    }

    public function test_vorschau_nur_fuer_erfasste_pdf(): void
    {
        $this->get('/vorschau/gibt-es-nicht')->assertNotFound();
        $document = DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->whereNotNull('publisher_id')->where('file_url', 'like', 'https://%.pdf')->value('act_key');
        Http::fakeSequence()->push('%PDF-1.7 Test')->push('<html>keine Datei</html>')->push('', 500);
        $this->get("/vorschau/{$document}")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get("/vorschau/{$document}")->assertStatus(502);
        $this->get("/vorschau/{$document}")->assertStatus(502);
    }
}
