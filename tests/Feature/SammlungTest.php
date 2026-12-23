<?php

namespace Tests\Feature;

use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use App\Models\Rubrik;
use App\Models\User;
use App\Sammlung\Ablage;
use App\Sammlung\EigenesCss;
use App\Support\Bereiche;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BestandTestCase;

final class SammlungTest extends BestandTestCase
{
    private const URL = '/redaktion/sammlungen/ps-truellikon';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(Ablage::DISK);
    }

    public function test_nur_zugeteilte_sammlungen(): void
    {
        $user = $this->editor('ps-truellikon');
        $this->actingAs($user)->get(self::URL)->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/sammlung')->has('rubriken')->has('erlasse'));
        $this->get('/redaktion/sammlungen/pg-meilen')->assertForbidden();
        $this->get('/redaktion/importe')->assertForbidden();
        $this->post('/redaktion/sammlungen', ['traeger' => 'eg:Adliswil'])->assertForbidden();
        $this->get('/redaktion')->assertInertia(fn (AssertableInertia $p) => $p->where('gemeinsam', false)->has('sammlungen', 1));
        $foreign = Rubrik::query()->where('publisher_id', Publisher::query()->where('publisher_key', 'pg-meilen')->value('id'))->firstOrFail();
        $this->put(self::URL."/rubriken/{$foreign->id}", ['title' => 'X'])->assertNotFound();
        $this->post(self::URL.'/erlasse', $this->act(['section_id' => $foreign->id]))->assertSessionHasErrors('section_id');
    }

    public function test_entwurf_bleibt_unsichtbar_bis_zur_publikation(): void
    {
        $this->actingAs($this->editor('ps-truellikon'));
        $this->post(self::URL.'/erlasse', $this->act())->assertSessionHasNoErrors();
        $act = Erlass::query()->where('title', 'Reglement Testbetrieb')->firstOrFail();
        $version = $act->versions()->firstOrFail();
        $this->assertSame('draft', $version->status);
        $draft = $this->get((string) $version->file_url)->assertOk();
        $this->assertStringContainsString('no-store', (string) $draft->headers->get('Cache-Control'));

        $this->post('/abmelden');
        $this->assertStringNotContainsString('Testbetrieb', (string) $this->get('/daten/organisationen')->getContent());
        $this->getJson("/api/v1/legal-acts/{$act->id}")->assertNotFound();
        $this->assertStringNotContainsString('Testbetrieb', (string) $this->getJson('/api/v1/search?q=Testbetrieb')->getContent());
        $this->get((string) $version->file_url)->assertNotFound();

        $this->actingAs($this->editor('ps-truellikon'))->put(self::URL."/erlasse/{$act->id}/fassungen/{$version->id}/publizieren")->assertSessionHasNoErrors();
        $this->post('/abmelden');
        $this->assertStringContainsString('Testbetrieb', (string) $this->get('/daten/organisationen')->getContent());
        $this->getJson("/api/v1/legal-acts/{$act->id}")->assertOk();
        $this->get('/vorschau/'.rawurlencode($act->act_key))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_neue_fassung_ersetzt_die_bisherige(): void
    {
        $this->actingAs($this->editor('ps-truellikon'));
        $this->post(self::URL.'/erlasse', $this->act(['publizieren' => true, 'valid_from' => '2024-01-01']))->assertSessionHasNoErrors();
        $act = Erlass::query()->where('title', 'Reglement Testbetrieb')->firstOrFail();
        $url = self::URL."/erlasse/{$act->id}/fassungen";
        $this->post($url, ['datei' => $this->pdf('a'), 'publizieren' => true])->assertSessionHasErrors('datei');
        $this->post($url, ['datei' => $this->pdf('b'), 'publizieren' => true, 'valid_from' => '2023-01-01'])->assertSessionHasErrors('gueltig_seit');
        $this->post($url, ['datei' => $this->pdf('b'), 'textdatei' => UploadedFile::fake()->createWithContent('t.md', '# Text'), 'publizieren' => true, 'valid_from' => '2026-08-01'])->assertSessionHasNoErrors();
        $old = Fassung::query()->where('legal_act_id', $act->id)->where('status', 'superseded')->firstOrFail();
        $this->assertSame('2026-07-31', $old->valid_until);
        $this->assertDatabaseHas('act_versions', ['legal_act_id' => $act->id, 'status' => 'current', 'text_markdown' => '# Text', 'label' => 'Stand 01.08.2026']);

        $this->put(self::URL."/erlasse/{$act->id}/aufheben", ['aufgehoben_per' => '2026-12-31'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('Testbetrieb', (string) $this->get('/daten/organisationen')->getContent());
        $this->delete(self::URL."/erlasse/{$act->id}")->assertSessionHasErrors('erlass');
    }

    public function test_aehnlicher_titel_braucht_bestaetigung_und_nur_pdf(): void
    {
        $this->actingAs($this->editor('ps-truellikon'));
        $this->post(self::URL.'/erlasse', $this->act())->assertSessionHasNoErrors();
        $again = $this->act(['title' => 'Reglement Testbetrieb vom 1.1.2026', 'datei' => $this->pdf('b')]);
        $this->post(self::URL.'/erlasse', $again)->assertSessionHasErrors('aehnlich');
        $this->post(self::URL.'/erlasse', [...$again, 'datei' => $this->pdf('b'), 'trotzdem' => true])->assertSessionHasNoErrors();
        $this->post(self::URL.'/erlasse', $this->act(['title' => 'Anderes', 'datei' => UploadedFile::fake()->createWithContent('x.pdf', '<script>')]))->assertSessionHasErrors('datei');
    }

    public function test_rubriken(): void
    {
        $this->actingAs($this->editor('ps-truellikon'));
        $this->post(self::URL.'/rubriken', ['title' => 'Oben', 'number' => '9'])->assertSessionHasNoErrors();
        $top = Rubrik::query()->where('title', 'Oben')->firstOrFail();
        $this->post(self::URL.'/rubriken', ['title' => 'Unten', 'parent_id' => $top->id])->assertSessionHasNoErrors();
        $child = Rubrik::query()->where('title', 'Unten')->firstOrFail();
        $this->put(self::URL."/rubriken/{$top->id}", ['title' => 'Oben', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
        $this->delete(self::URL."/rubriken/{$top->id}")->assertSessionHasErrors('rubrik');
        $before = Rubrik::query()->where('publisher_id', $top->publisher_id)->whereNull('parent_id')->orderBy('position')->pluck('id')->all();
        $this->put(self::URL."/rubriken/{$top->id}/reihenfolge", ['richtung' => -1])->assertSessionHasNoErrors();
        $after = Rubrik::query()->where('publisher_id', $top->publisher_id)->whereNull('parent_id')->orderBy('position')->pluck('id')->all();
        $this->assertSame(array_search($top->id, $before, true) - 1, array_search($top->id, $after, true));
        $this->delete(self::URL."/rubriken/{$child->id}")->assertSessionHasNoErrors();
        $this->delete(self::URL."/rubriken/{$top->id}")->assertSessionHasNoErrors();
    }

    public function test_neue_sammlung(): void
    {
        $this->actingAs($this->editor());
        $this->post('/redaktion/sammlungen', ['traeger' => 'eg:Adliswil', 'website' => 'https://www.adliswil.example'])->assertRedirect('/redaktion/sammlungen/pg-adliswil');
        $this->get('/org/pg-adliswil')->assertOk();
        $this->post('/redaktion/sammlungen', ['traeger' => 'eg:Adliswil'])->assertSessionHasErrors('traeger');
    }

    public function test_eigenes_css_wird_geprueft(): void
    {
        $this->actingAs($this->editor('ps-truellikon'));
        $this->put(self::URL.'/css', ['css' => '@import "x.css";'])->assertSessionHasErrors('css');
        $this->put(self::URL.'/css', ['css' => ':host { --cx-primary: #123456 }'])->assertSessionHasNoErrors();
        $this->getJson('/api/v1/embed/ps-truellikon')->assertOk()->assertSee('#123456');
    }

    #[DataProvider('unsafeCss')]
    public function test_unsicheres_css(string $css): void
    {
        $this->assertNotSame([], EigenesCss::errors($css, 'https://www.gemeinde.example'));
    }

    /** @return iterable<string, array{string}> */
    public static function unsafeCss(): iterable
    {
        yield 'import' => ['@import url(https://www.gemeinde.example/a.css);'];
        yield 'maskiert' => ['@\69mport "a.css";'];
        yield 'fremd' => ['a{background:url(https://fremd.example/a.png)}'];
        yield 'fremd maskiert' => ['a{background:u\72l("https://fremd.example/a.png")}'];
        yield 'ohne Protokoll' => ['a{background:url(//fremd.example/a.png)}'];
        yield 'data' => ['a{background:url(data:image/svg+xml,x)}'];
        yield 'aehnlicher Name' => ['a{background:url(https://gemeinde.example.fremd.example/a.png)}'];
        yield 'image-set' => ['a{background:image-set("https://fremd.example/a.png" 1x)}'];
        yield 'expression' => ['a{width:expression(alert(1))}'];
        yield 'behavior' => ['a{behavior:url(x.htc)}'];
        yield 'Kommentar' => ['a{background:ur/**/l(https://fremd.example/a.png)}@import/**/"a";'];
        yield 'offen' => ['a{color:red'];
        yield 'gross' => [str_repeat('a', EigenesCss::MAX_BYTES + 1)];
    }

    public function test_erlaubtes_css_und_kontrast(): void
    {
        $this->assertSame([], EigenesCss::errors('.cx{background:url("https://gemeinde.example/bild.png");color:#111}', 'https://www.gemeinde.example'));
        $this->assertCount(1, EigenesCss::warnings('.cx{color:#aaa;background:#fff} .b{color:#111;background:#fff}'));
    }

    private function editor(?string $publisher = null): User
    {
        $user = User::factory()->editor()->create();
        if ($publisher !== null) {
            $user->publishers()->attach(Publisher::query()->where('publisher_key', $publisher)->value('id'));
        }

        return $user;
    }

    private function pdf(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent("{$content}.pdf", "%PDF-1.4\n{$content}\n%%EOF");
    }

    /**
     * @param  array<string, mixed>  $more
     * @return array<string, mixed>
     */
    private function act(array $more = []): array
    {
        $section = Rubrik::query()->where('publisher_id', Publisher::query()->where('publisher_key', 'ps-truellikon')->value('id'))->firstOrFail();

        return ['title' => 'Reglement Testbetrieb', 'section_id' => $section->id, 'act_type' => 'authority_act', 'document_class' => 'A', 'datei' => $this->pdf('a'), ...$more];
    }

    public function test_pflichtkatalog_von_hand_zuordnen(): void
    {
        $org = 'ps-truellikon';
        $user = User::factory()->editor()->create();
        $user->publishers()->attach(Publisher::query()->where('publisher_key', $org)->value('id'));
        $this->actingAs($user);
        $matrix = Bereiche::get('matrix');
        $key = collect($matrix['zeilen'])->firstOrFail(fn (array $z): bool => $z['pflicht'] && ($z['stufe'] ?? '') === 'P' && ! isset($matrix['zellen'][$z['key']][$org]) && ! isset($matrix['pflicht'][$org]['keine_relevanz'][$z['key']]))['key'];
        $count = fn (): int => Bereiche::get('matrix')['pflicht'][$org]['stufen']['P'][0];
        $before = $count();
        $url = "/redaktion/matrix/{$org}/{$key}";
        $documents = $this->getJson($url)->assertOk()->assertJson(['status' => 'nein', 'hand' => false, 'katalog' => true])->json('dokumente');

        $this->put($url, ['status' => 'ja', 'dokumente' => ['pg-truellikon:gemeindeordnung']])->assertSessionHasErrors();
        $this->put($url, ['status' => 'ja', 'dokumente' => []])->assertSessionHasErrors();
        $this->put($url, ['status' => 'ja', 'dokumente' => [$documents[0]['id']]])->assertSessionHasNoErrors();
        $this->assertSame($before + 1, $count());
        $this->getJson($url)->assertJson(['status' => 'ja', 'hand' => true])->assertJsonPath('dokumente.0.gewaehlt', true);
        $this->put($url, ['status' => 'nein'])->assertSessionHasNoErrors();
        $this->assertSame($before, $count());
        $this->getJson("/api/v1/matrix?publisher_keys={$org}")->assertOk()->assertDontSee('"nein"', false);
        $this->delete($url)->assertSessionHasNoErrors();
        $this->getJson($url)->assertJson(['hand' => false]);

        $this->put("/redaktion/matrix/pg-truellikon/{$key}", ['status' => 'nein'])->assertForbidden();
    }
}
