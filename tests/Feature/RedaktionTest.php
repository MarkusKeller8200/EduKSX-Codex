<?php

namespace Tests\Feature;

use App\Models\Inhaltsaenderung;
use App\Models\Inhaltsimport;
use App\Models\Publisher;
use App\Models\User;
use App\Pflege\Paket;
use App\Support\Bereiche;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;
use Tests\BestandTestCase;

final class RedaktionTest extends BestandTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->editor()->create());
    }

    public function test_datei_probelauf_uebernahme_freigabe(): void
    {
        $basis = array_values(Paket::entries('legal_bases'))[0];
        $file = fn (array $entry): UploadedFile => UploadedFile::fake()->createWithContent('inhalte.json', (string) json_encode(['format_version' => '1.0', 'legal_bases' => [$entry]]));
        $this->post('/redaktion/importe', ['datei' => $file([...$basis, 'relevance' => 'Neuer Hinweis'])])->assertRedirect();
        $dry = Inhaltsimport::query()->firstOrFail();
        $this->assertSame(['dry_run', 'validated'], [$dry->mode, $dry->status]);
        $this->get("/redaktion/importe/{$dry->id}")->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/import')->has('eintraege', 1)->where('eintraege.0.aktion', 'update')->where('eintraege.0.aenderungen.relevance.new', 'Neuer Hinweis'));

        $this->post("/redaktion/importe/{$dry->id}/uebernehmen")->assertRedirect();
        $item = Inhaltsaenderung::query()->where('publication_status', 'draft')->firstOrFail();
        $this->assertNotSame('Neuer Hinweis', Paket::entry('legal_bases', (string) $basis['number'])['relevance'] ?? null);
        $this->post("/redaktion/importe/{$item->content_import_id}/entscheid", ['entscheid' => 'veroeffentlichen', 'eintraege' => [$item->id]])->assertSessionHasNoErrors();
        $this->assertSame('Neuer Hinweis', Paket::entry('legal_bases', (string) $basis['number'])['relevance'] ?? null);
        $this->post("/redaktion/importe/{$item->content_import_id}/entscheid", ['entscheid' => 'ablehnen', 'eintraege' => [$item->id]])->assertSessionHasErrors('item');
        $this->get('/redaktion/importe')->assertOk();
    }

    public function test_unlesbare_datei(): void
    {
        $this->post('/redaktion/importe', ['datei' => UploadedFile::fake()->createWithContent('x.json', '{kaputt')])->assertSessionHasErrors();
        $this->assertSame(0, Inhaltsimport::query()->count());
    }

    public function test_jeder_eintrag_laesst_sich_unveraendert_speichern(): void
    {
        foreach (['norm_hierarchies' => 'hierarchy_key', 'parent_guide_topics' => 'topic_key', 'mandatory_documents' => 'document_key', 'legal_bases' => 'number'] as $list => $field) {
            $this->get("/redaktion/inhalte/{$list}")->assertOk();
            $entry = array_values(Paket::entries($list))[0];
            $this->get("/redaktion/inhalte/{$list}/eintrag?schluessel=".urlencode((string) $entry[$field]))->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/inhalt')->where('neu', false));
            $this->post("/redaktion/inhalte/{$list}/eintrag", ['eintrag' => $entry])->assertSessionHasNoErrors()->assertSessionHas('status', 'Es hat sich nichts geändert.');
        }
    }

    public function test_eintrag_von_hand_anlegen_und_loeschen(): void
    {
        $url = '/redaktion/inhalte/mandatory_documents/eintrag';
        $this->post($url, ['eintrag' => ['document_key' => 'Falsch!']])->assertSessionHasErrors('eintrag');
        $entry = [...array_values(Paket::entries('mandatory_documents'))[0], 'document_key' => 'test-dokument', 'document' => 'Testdokument'];
        $this->post($url, ['eintrag' => $entry])->assertSessionHasNoErrors();
        $this->publishAll();
        $this->assertSame('Testdokument', Paket::entry('mandatory_documents', 'test-dokument')['document'] ?? null);
        $this->delete($url, ['schluessel' => 'test-dokument'])->assertRedirect();
        $this->assertNotNull(Paket::entry('mandatory_documents', 'test-dokument'));
        $this->publishAll();
        $this->assertNull(Paket::entry('mandatory_documents', 'test-dokument'));
    }

    private function publishAll(): void
    {
        $item = Inhaltsaenderung::query()->where('publication_status', 'draft')->firstOrFail();
        $this->post("/redaktion/importe/{$item->content_import_id}/entscheid", ['entscheid' => 'veroeffentlichen', 'eintraege' => [$item->id]])->assertSessionHasNoErrors();
    }

    public function test_vorschlaege_der_normenhierarchie_uebernehmen_und_ablehnen(): void
    {
        $shown = fn (string $id): array => collect(Bereiche::get('hierarchien_redaktion'))->firstWhere('id', $id) ?? [];
        $pair = fn (array $s): string => "{$s['von']}>{$s['nach']}";
        $topic = collect(Bereiche::get('hierarchien_redaktion'))->firstOrFail(fn (array $h): bool => count($h['vorschlaege']) >= 2);
        [$no, $yes] = $topic['vorschlaege'];
        $url = "/redaktion/hierarchien/{$topic['id']}/vorschlaege";

        $this->post($url, ['entscheid' => 'ablehnen', 'paare' => ['gibt>esnicht']])->assertSessionHasErrors('paare');
        $this->post($url, ['entscheid' => 'ablehnen', 'paare' => [$pair($no)]])->assertSessionHasNoErrors();
        $this->assertNotContains($pair($no), array_map($pair, $shown($topic['id'])['vorschlaege']));
        $this->assertCount(count($topic['kanten']), $shown($topic['id'])['kanten']);
        $this->get("/hierarchie/{$topic['id']}")->assertInertia(fn (AssertableInertia $p) => $p->where('abgelehnt', [['von' => $no['von'], 'nach' => $no['nach']]]));

        $this->post($url, ['entscheid' => 'uebernehmen', 'paare' => [$pair($yes)]])->assertRedirect();
        $this->assertCount(count($topic['kanten']), $shown($topic['id'])['kanten']);   // erst mit der Freigabe
        $item = Inhaltsaenderung::query()->where('publication_status', 'draft')->sole();
        $this->post("/redaktion/importe/{$item->content_import_id}/entscheid", ['entscheid' => 'veroeffentlichen', 'eintraege' => [$item->id]])->assertSessionHasNoErrors();
        $this->assertContains($pair($yes), array_map($pair, $shown($topic['id'])['kanten']));
        // Abgelehntes übersteht die Freigabe und lässt sich zurückholen
        $this->assertNotContains($pair($no), array_map($pair, $shown($topic['id'])['vorschlaege']));
        $this->post($url, ['entscheid' => 'zurueckholen', 'paare' => [$pair($no)]])->assertSessionHasNoErrors();
        $this->assertContains($pair($no), array_map($pair, $shown($topic['id'])['vorschlaege']));

        $this->actingAs(User::factory()->withTwoFactor()->create())->post($url, ['entscheid' => 'ablehnen', 'paare' => [$pair($no)]])->assertForbidden();
    }

    public function test_vorschlaege_sind_ohne_anmeldung_nicht_sichtbar(): void
    {
        $topic = collect(Bereiche::get('hierarchien_redaktion'))->firstOrFail(fn (array $h): bool => count($h['vorschlaege']) >= 1);
        $url = "/hierarchie/{$topic['id']}";
        $this->get($url)->assertInertia(fn (AssertableInertia $p) => $p->has('vorschlaege', count($topic['vorschlaege'])));
        $own = User::factory()->editor()->create();
        $own->publishers()->attach(Publisher::query()->value('id'));
        $this->actingAs($own)->get($url)->assertInertia(fn (AssertableInertia $p) => $p->where('vorschlaege', []));

        $this->app['auth']->forgetGuards();
        $this->get($url)->assertInertia(fn (AssertableInertia $p) => $p->where('vorschlaege', []));
        $this->assertStringNotContainsString('vorschlaege', (string) $this->get('/daten/hierarchien')->assertOk()->getContent());
        $this->get('/daten/hierarchien_redaktion')->assertNotFound();
    }
}
