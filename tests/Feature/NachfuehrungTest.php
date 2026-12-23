<?php

namespace Tests\Feature;

use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use App\Models\User;
use App\Nachfuehrung\Abruf;
use App\Nachfuehrung\FedlexText;
use App\Nachfuehrung\Nachfuehrung;
use App\Sammlung\PdfText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Tests\BestandTestCase;

/** Bundes- und Kantonsrecht nachführen (#41); Fedlex und ZH-Lex sind nachgestellt */
final class NachfuehrungTest extends BestandTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 09:00:00');
        Sleep::fake();
        Http::preventStrayRequests();
    }

    public function test_umwandlung_wie_im_prototyp(): void
    {
        $result = FedlexText::markdown((string) file_get_contents(base_path('tests/Fixtures/fedlex.html.txt'))) ?? $this->fail('nicht gelesen');
        $this->assertSame([2, 3, 3], [$result['absaetze'], $result['fussnoten'], $result['artikel']]);
        // Vergleichsstück: Ausgabe von tools/fedlex.py des Prototyps für dieselbe Datei
        $this->assertSame((string) file_get_contents(base_path('tests/Fixtures/fedlex.md.txt')), $result['markdown']);
        $this->assertNull(FedlexText::markdown('<html><body><h1>Wartung</h1></body></html>'));
    }

    public function test_bund_neue_fassung_wird_entwurf_und_erst_mit_freigabe_oeffentlich(): void
    {
        $this->fedlex(['20200701', '20261101', '20270101']);
        $act = Erlass::query()->where('citation', 'SR 151.3')->sole();
        $old = Fassung::query()->where('legal_act_id', $act->id)->sole();
        $updates = app(Nachfuehrung::class);
        $this->assertSame(['SR 151.3 '.$act->title.': Stand 01.11.2026'], $updates->run(true, ['SR 151.3'])['neu']);
        $this->assertSame(0, Nachfuehrung::pending()->count());
        $updates->run(false, ['SR 151.3']);
        $this->assertSame([], $updates->run(false, ['SR 151.3'])['neu']);   // derselbe Stand kommt nicht zweimal
        $draft = Nachfuehrung::pending()->sole();
        $this->getJson("/api/v1/legal-acts/{$act->id}/versions")->assertJsonCount(1, 'data');
        $this->get("/daten/text/{$act->act_key}/20261101")->assertNotFound();

        $this->actingAs(User::factory()->editor()->create());
        $this->get('/redaktion/nachfuehrung')->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/nachfuehrung')->where('fassungen.0.fundstelle', 'SR 151.3'));
        $this->get("/redaktion/nachfuehrung/{$draft->id}")->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/nachfuehrung-fassung')->where('davor', $old->label)->has('text.delta.aenderungen'));
        $this->put("/redaktion/nachfuehrung/{$draft->id}")->assertRedirect('/redaktion/nachfuehrung')->assertSessionHasNoErrors();
        $this->assertSame(['current', 'superseded', '2026-11-01'], [$draft->refresh()->status, $old->refresh()->status, $old->valid_until]);
        $this->assertTrue(DB::table('act_version_differences')->where('old_version_id', $old->id)->where('new_version_id', $draft->id)->whereRaw("changed_locations <> '{}'")->exists());
        $this->getJson("/api/v1/legal-acts/{$act->id}/versions")->assertJsonCount(2, 'data');
        $this->get("/daten/text/{$act->act_key}/20261101")->assertOk()->assertSee('Beispielgesetz');
        $this->get("/text/{$act->act_key}/20261101")->assertOk();
        $this->get('/aenderungen')->assertOk();
        $this->put("/redaktion/nachfuehrung/{$draft->id}")->assertNotFound();
    }

    /** Befund aus dem ersten echten Lauf (#55): Eine bekannte künftige Fassung verdeckte die heute gültige. */
    public function test_gueltige_fassung_trotz_bekannter_kuenftiger(): void
    {
        $updates = app(Nachfuehrung::class);
        $act = Erlass::query()->where('citation', 'SR 101')->sole();
        $row = fn (string $label): Fassung => Fassung::query()->where('legal_act_id', $act->id)->where('label', "Stand {$label}")->sole();
        $future = $row('01.01.2029');
        $this->assertNull($future->text_markdown);
        $this->fedlex(['20240303', '20260308', '20290101'], 'cc/1999/404');
        $updates->run(false, ['SR 101']);
        $draft = Nachfuehrung::pending()->sole();
        $this->assertSame('2026-03-08', $draft->valid_from);
        $updates->accept($draft, false, null);
        $this->assertSame(['current', '2029-01-01'], [$draft->refresh()->status, $draft->valid_until]);
        $this->assertSame(['superseded', '2026-03-08'], [$row('03.03.2024')->status, $row('03.03.2024')->valid_until]);
        $this->assertSame([], $updates->run(false, ['SR 101'])['neu']);

        // Die künftige gilt: Die bisherige ist ersetzt, der Text kommt nach und die Fassung behält ihre Kennung
        $this->travelTo('2029-01-02 09:00:00');
        Nachfuehrung::rollOver();
        $this->assertSame('superseded', $draft->refresh()->status);
        $updates->run(false, ['SR 101']);
        $updates->accept(Nachfuehrung::pending()->sole(), false, null);
        $future = $row('01.01.2029');   // genau eine
        $this->assertSame(['current', null, '20290101'], [$future->status, $future->valid_until, $future->getAttribute('supplement_number')]);
        $this->assertNotNull($future->text_markdown);
        $this->assertSame([], $updates->run(false, ['SR 101'])['neu']);
    }

    public function test_geschuetztes_leerzeichen_in_der_absatznummer(): void
    {
        $html = str_replace('<sup>2</sup>', "<sup>2\u{A0}</sup>", (string) file_get_contents(base_path('tests/Fixtures/fedlex.html.txt')), $count);
        $this->assertGreaterThan(0, $count);
        $this->assertSame((string) file_get_contents(base_path('tests/Fixtures/fedlex.md.txt')), FedlexText::markdown($html)['markdown'] ?? null);
    }

    public function test_abgelehntes_kommt_nicht_wieder(): void
    {
        $this->fedlex(['20261101']);
        $updates = app(Nachfuehrung::class);
        $updates->run(false, ['SR 151.3']);
        $this->actingAs(User::factory()->editor()->create())->delete('/redaktion/nachfuehrung/'.Nachfuehrung::pending()->sole()->id)->assertRedirect();
        $this->assertSame([0, []], [Nachfuehrung::pending()->count(), $updates->run(false, ['SR 151.3'])['neu']]);
    }

    public function test_kanton_text_aus_dem_pdf_erst_nach_bestaetigung(): void
    {
        if (! PdfText::available()) {
            $this->markTestSkipped('pdftotext (poppler) fehlt.');
        }
        $path = '/de/politik-staat/gesetze-beschluesse/gesetzessammlung/zhlex-ls/erlass-412_107-2021_10_06-2022_01_01-';
        $page = fn (string $n, string $on): string => "<html><body><main><h2>Spitalschulverordnung</h2><dl><dt>Erlassdatum</dt><dd>06.10.2021</dd><dt>Inkraftsetzungsdatum</dt><dd>01.01.2022</dd><dt>Publikationsdatum</dt><dd> {$on} </dd></dl>"
            ."<a href=\"https://www.notes.zh.ch/appl/zhlex_r.nsf/OpenAttachment?Open&amp;docid=ABC123&amp;file=412.107_{$n}.pdf\">PDF</a><ul><li><a href=\"{$path}135.html\">135 (01.11.2026 - )</a></li><li><a href=\"{$path}115.html\">115 (01.01.2022 - 01.11.2026)</a></li></ul></main></body></html>";
        Http::fake([
            'www.zh.ch/*lawcollectionsearch*' => Http::response(['data' => [['referenceNumber' => '412.107.1', 'withdrawalDate' => '', 'link' => '/falsch'], ['referenceNumber' => '412.107', 'withdrawalDate' => '', 'link' => "{$path}135.html"]]]),
            "www.zh.ch{$path}135.html" => Http::response($page('135', '01.11.2026')),
            'www.notes.zh.ch/*' => Http::response((string) file_get_contents(base_path('tests/Fixtures/reglement.pdf'))),
        ]);
        // vor dem Publikationsdatum noch kein Vorschlag, sonst gälte der Nachtrag zu früh
        $this->travelTo('2026-10-31 09:00:00');
        $this->assertSame([], app(Nachfuehrung::class)->run(false, ['LS 412.107'])['neu']);
        $this->travelTo('2026-12-23 09:00:00');
        app(Nachfuehrung::class)->run(false, ['LS 412.107']);
        $draft = Nachfuehrung::pending()->sole();
        $this->assertSame(['Nachtrag 135', '2026-11-01', null, 5], [$draft->label, $draft->valid_from, $draft->text_markdown, $draft->getAttribute('page_count')]);
        $this->assertStringContainsString('### Art. 1 Zweck', (string) $draft->text_draft);
        app(Nachfuehrung::class)->accept($draft, false, null);
        $this->assertSame(['current', null, null], [$draft->refresh()->status, $draft->text_markdown, $draft->text_draft]);
        $this->get('/texte')->assertOk();
    }

    public function test_stoerung_beim_abruf_laesst_alles_wie_es_ist(): void
    {
        Http::fake(['*' => Http::response('Wartung', 503)]);
        $this->artisan('codex:nachfuehren', ['fundstelle' => ['SR 151.3', 'LS 412.107']])->expectsOutputToContain('Fedlex')->assertFailed();
        $this->assertSame(0, Nachfuehrung::pending()->count());
        $this->expectException(RuntimeException::class);
        Abruf::get('https://localhost/geheim');
    }

    public function test_nur_konten_fuer_gemeinsame_inhalte(): void
    {
        $user = User::factory()->editor()->create();
        $user->publishers()->attach(Publisher::query()->where('publisher_key', 'pg-meilen')->value('id'));
        $this->actingAs($user)->get('/redaktion/nachfuehrung')->assertForbidden();
    }

    /** @param  list<string>  $dates */
    private function fedlex(array $dates, string $path = 'cc/2003/667'): void
    {
        $rows = array_map(fn (string $d): array => ['act' => ['value' => "https://fedlex.data.admin.ch/eli/{$path}"], 'date' => ['value' => implode('-', [substr($d, 0, 4), substr($d, 4, 2), substr($d, 6)])], 'url' => ['value' => "https://fedlex.data.admin.ch/filestore/{$d}.html"]], $dates);
        Http::fake([
            'fedlex.data.admin.ch/sparqlendpoint*' => Http::response(['results' => ['bindings' => $rows]]),
            'fedlex.data.admin.ch/filestore/*' => Http::response((string) file_get_contents(base_path('tests/Fixtures/fedlex.html.txt'))),
        ]);
    }
}
