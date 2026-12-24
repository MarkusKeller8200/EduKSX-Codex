<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Bereiche;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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

    /** Offene Seiten fragen die laufende Version ab; das darf keine Sitzung anlegen oder verlängern (#93) */
    public function test_laufende_version_ohne_sitzung(): void
    {
        config(['codex.version' => '1.2.3', 'codex.stufe' => 'beta', 'codex.build' => 'abc1234']);
        $response = $this->get('/version.json')->assertOk()->assertExactJson(['version' => '1.2.3', 'stage' => 'beta', 'build' => 'abc1234']);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame([], $response->headers->getCookies());
    }

    /** Jede Schulgemeinde lässt sich öffnen; mit erfasster Sammlung führt die Adresse zur Organisation (#86) */
    public function test_alle_schulgemeinden(): void
    {
        $communities = Bereiche::get('schulgemeinden');
        $this->assertCount(60, $communities);
        foreach ($communities as $community) {
            $response = $this->get('/sg/'.rawurlencode($community['name']));
            if (isset($community['org'])) {
                $response->assertRedirect('/org/'.$community['org']);
            } else {
                $response->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component('schulgemeinde')->where('name', $community['name']));
            }
        }
        $this->get('/sg/Gibt-es-nicht')->assertNotFound();
    }

    public function test_unbekannte_adressen(): void
    {
        foreach (['/org/gibt-es-nicht', '/bezirk/Nirgends', '/text/999.999', '/daten/gibt-es-nicht', '/embed/gibt-es-nicht', '/demo/gibt-es-nicht'] as $url) {
            $this->get($url)->assertNotFound();
        }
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
        $this->putJson('/redaktion/pruefliste/ps-truellikon', ['erlass' => 'gibt-es-nicht', 'fassung' => '1', 'titel' => 'X', 'status' => 'adapted'])->assertNotFound();
    }

    /** Fünf Zustände je Prüfauftrag, Bemerkung nur für die Redaktion (CDX-F-28) */
    public function test_stand_und_bemerkung_je_pruefauftrag(): void
    {
        $change = collect(Bereiche::get('monitoring')['aenderungen'])->firstOrFail(fn (array $a): bool => $a['dokumente'] !== []);
        $document = $change['dokumente'][0];
        $url = "/redaktion/pruefliste/{$document['org']}";
        $entry = ['erlass' => $change['nr'], 'fassung' => $change['nach'], 'titel' => $document['titel']];
        $this->putJson($url, [...$entry, 'status' => 'adapted'])->assertUnauthorized();
        $this->actingAs(User::factory()->editor()->create());
        $this->putJson($url, [...$entry, 'status' => 'egal'])->assertJsonValidationErrors('status');
        $this->putJson($url, [...$entry, 'status' => 'adaptation_needed', 'notiz' => 'Teilrevision geplant'])->assertNoContent();
        $key = implode('|', [...array_slice(array_values($entry), 0, 2), $document['org'], $document['titel']]);
        $page = $this->get('/aenderungen')->assertOk();
        $page->assertInertia(fn (AssertableInertia $p) => $p->where('pruefung.geprueft', fn ($all): bool => collect($all)->get($key)['status'] === 'adaptation_needed' && collect($all)->get($key)['notiz'] === 'Teilrevision geplant'));
        $this->putJson($url, [...$entry, 'status' => 'open', 'notiz' => 'weg'])->assertNoContent();
        $this->assertDatabaseMissing('change_review_items', ['note' => 'weg']);
        $this->assertSame(0, DB::table('change_review_items')->where('status', '<>', 'open')->count());
        auth()->logout();
        $this->get('/aenderungen')->assertOk()->assertDontSee('Teilrevision geplant')->assertInertia(fn (AssertableInertia $p) => $p->where('pruefung', null));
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
