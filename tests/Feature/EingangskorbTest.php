<?php

namespace Tests\Feature;

use App\Models\Eingang;
use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use App\Models\Rubrik;
use App\Models\User;
use App\Sammlung\Erlasse;
use App\Sammlung\Muster;
use App\Sammlung\PdfText;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\BestandTestCase;
use ZipArchive;

/** Eingangskorb (#34, CX12–CX16): erkennen, vorschlagen, direkt einordnen, zurücknehmen */
final class EingangskorbTest extends BestandTestCase
{
    private const URL = '/redaktion/sammlungen/ps-truellikon/eingang';

    private Publisher $publisher;

    protected function setUp(): void
    {
        parent::setUp();
        if (! PdfText::available()) {
            $this->markTestSkipped('pdftotext (poppler) fehlt.');
        }
        Storage::fake('erlasse');
        $this->actingAs(User::factory()->editor()->create());
        $this->publisher = Publisher::query()->where('publisher_key', 'ps-truellikon')->firstOrFail();
    }

    public function test_unbekanntes_dokument_wird_vorschlag_mit_gelesenen_angaben(): void
    {
        $this->upload('Anlagen_def.pdf', $this->fixture())->assertOk()->assertJsonPath('dateien.0.ergebnis', 'vorschlag');
        $item = Eingang::query()->firstOrFail();
        $this->assertSame(['pending', 'Reglement über die Benützung der Schulanlagen', 'authority_act', '2024-03-12', 'Schulpflege'], [$item->status, $item->title, $item->act_type, $item->resolved_on, $item->issuer]);
        $this->assertNotNull($item->valid_from);
        $this->assertStringContainsString('### Art. 1 Zweck', (string) $item->text_draft);
        // Die gleiche Datei nochmals: verworfen mit Hinweis
        $this->upload('anders.pdf', $this->fixture())->assertJsonPath('dateien.0.ergebnis', 'doppelt');

        $this->get(self::URL)->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/eingang')->has('offen', 1)->where('offen.0.text', 'ausgelesen'));
        $this->put(self::URL."/{$item->id}", [...$this->entry($item), 'section_id' => null])->assertSessionHasErrors('section_id');
        $section = Rubrik::query()->where('publisher_id', $this->publisher->id)->firstOrFail();
        $this->put(self::URL."/{$item->id}", [...$this->entry($item), 'section_id' => $section->id, 'trotzdem' => true])->assertSessionHasNoErrors();
        $version = Fassung::query()->findOrFail($item->refresh()->act_version_id);
        // Ausgelesener Text bleibt Entwurf, auch wenn die Fassung publiziert wird
        $this->assertSame(['draft', null, false], [$version->status, $version->text_markdown, $item->auto_filed]);
        $this->put(self::URL.'/freigeben')->assertSessionHasNoErrors();
        $this->assertSame(['current', null], [$version->refresh()->status, $version->text_markdown]);
        $this->upload('nochmals.pdf', $this->fixture())->assertJsonPath('dateien.0.ergebnis', 'doppelt');
    }

    public function test_genaue_benennung_wird_direkt_neue_fassung_und_laesst_sich_zuruecknehmen(): void
    {
        $act = $this->actWithCurrent();
        $old = Fassung::query()->where('legal_act_id', $act->id)->where('status', 'current')->firstOrFail();
        $this->upload('100.02-20260801_PST_Schulgemeindeordnung.pdf', $this->pdf('a'))->assertJsonPath('dateien.0.ergebnis', 'eingeordnet');
        $item = Eingang::query()->firstOrFail();
        $this->assertSame([$act->id, true, 'filed'], [$item->legal_act_id, $item->auto_filed, $item->status]);
        $this->assertSame(['draft', 'current'], [Fassung::query()->findOrFail($item->act_version_id)->status, $old->refresh()->status]);

        $this->put(self::URL."/{$item->id}/publizieren")->assertSessionHasNoErrors();
        $this->assertSame('superseded', $old->refresh()->status);
        $this->put(self::URL."/{$item->id}/zuruecknehmen")->assertSessionHasNoErrors();
        $old->refresh();
        $this->assertSame(['current', null], [$old->status, $old->valid_until]);
        $this->assertSame(['pending', null, $act->id], [$item->refresh()->status, $item->act_version_id, $item->legal_act_id]);
        $this->assertNull($act->refresh()->getAttribute('deleted_at'));

        $this->delete(self::URL."/{$item->id}")->assertSessionHasNoErrors();
        $this->assertSame([], Storage::disk('erlasse')->allFiles());
    }

    public function test_sofort_publizieren_nur_mit_einstellung(): void
    {
        $act = $this->actWithCurrent();
        $this->put(self::URL.'/einstellung', ['modus' => 'publish', 'hinweis' => false])->assertSessionHasNoErrors();
        $this->upload('100.02-20240801_PST_Schulgemeindeordnung.pdf', $this->pdf('b'))->assertJsonPath('dateien.0.ergebnis', 'publiziert');
        $version = Fassung::query()->findOrFail(Eingang::query()->firstOrFail()->act_version_id);
        $this->assertSame(['current', '2024-08-01'], [$version->status, substr((string) $version->valid_from, 0, 10)]);
        $this->assertFalse((bool) $this->publisher->refresh()->getAttribute('text_notice'));
    }

    public function test_jahrzahl_und_widersprechende_nummer_bleiben_vorschlag(): void
    {
        $section = Rubrik::query()->where('publisher_id', $this->publisher->id)->firstOrFail();
        $act = app(Erlasse::class)->create($this->publisher, ['title' => 'Tätigkeitsbericht 2024', 'order_number' => null, 'section_id' => $section->id, 'act_type' => 'non_legislative', 'document_class' => 'B', 'issuer' => null], ['label' => 'erfasst'], true, true, null);
        foreach (['Tätigkeitsbericht 2025.pdf', '100.02 Badeordnung.pdf'] as $i => $name) {
            $this->upload($name, $this->pdf("j{$i}"))->assertJsonPath('dateien.0.ergebnis', 'vorschlag');
        }
        $this->assertSame($act->id, Eingang::query()->where('file_name', 'like', 'T%')->sole()->legal_act_id);
    }

    /** Zwei Erlasse gleichen Titels: Es ist offen, welcher gemeint ist. Die Datei wartet, das Hochladen bricht nicht ab. */
    public function test_mehrdeutige_benennung_wartet_statt_abzubrechen(): void
    {
        $section = Rubrik::query()->where('publisher_id', $this->publisher->id)->firstOrFail();
        $title = (string) Muster::entries()->first(fn ($m): bool => ! Erlass::query()->where('publisher_id', $this->publisher->id)->where('title', 'ilike', "%{$m->title}%")->exists())?->title;
        foreach ([1, 2] as $n) {
            app(Erlasse::class)->create($this->publisher, ['title' => $title, 'order_number' => null, 'section_id' => $section->id, 'act_type' => 'non_legislative', 'document_class' => 'B', 'issuer' => null], ['label' => "erfasst {$n}"], true, true, null);
        }
        $this->upload("{$title}.pdf", $this->pdf('m'))->assertOk()->assertJsonPath('dateien.0.ergebnis', 'vorschlag');
        $this->assertSame('pending', Eingang::query()->sole()->status);
    }

    public function test_zip_mit_markdown_doppelten_und_fremden_dateien(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('../../Ordner/Konzept Pausenaufsicht Musterwil.pdf', $this->pdf('c'));
        $zip->addFromString('Ordner/Konzept Pausenaufsicht Musterwil.md', "# Konzept\r\n\r\nText");
        $zip->addFromString('kopie.pdf', $this->pdf('c'));
        $zip->addFromString('brief.docx', 'x');
        $zip->addFromString('falsch.pdf', '<html>');
        $zip->close();
        $response = $this->upload('Lieferung.zip', (string) file_get_contents($path))->assertOk();
        unlink($path);
        $results = collect((array) $response->json('dateien'))->countBy('ergebnis')->sortKeys()->all();
        $this->assertSame(['abgelehnt' => 2, 'doppelt' => 1, 'vorschlag' => 1], $results);
        $item = Eingang::query()->sole();
        $this->assertSame(['Konzept Pausenaufsicht Musterwil.pdf', "# Konzept\n\nText", 'non_legislative'], [$item->file_name, $item->text_markdown, $item->act_type]);
        $this->assertCount(1, Storage::disk('erlasse')->allFiles());
        $this->upload('kaputt.zip', 'PK kein zip')->assertUnprocessable();
    }

    /** Überwachter Ordner (#52): aufnehmen, verschieben, nichts löschen; frische und fremde Dateien bleiben liegen */
    public function test_ueberwachter_ordner(): void
    {
        $root = sys_get_temp_dir().'/codex-eingang-'.bin2hex(random_bytes(4));
        $own = "{$root}/ps-truellikon";
        File::ensureDirectoryExists($own);
        File::ensureDirectoryExists("{$root}/gibt-es-nicht");
        foreach (['Konzept Mittagstisch Musterwil.pdf' => $this->pdf('o'), 'Konzept Mittagstisch Musterwil.md' => '# Konzept', 'falsch.pdf' => '<html>', 'kaputt.zip' => 'PK', 'notiz.txt' => 'x', '../gibt-es-nicht/a.pdf' => $this->pdf('p'), 'frisch.pdf' => $this->pdf('q')] as $name => $content) {
            file_put_contents("{$own}/{$name}", $content);
            touch("{$own}/{$name}", time() - ($name === 'frisch.pdf' ? 5 : 300));
        }
        try {
            $this->artisan('codex:eingang')->assertSuccessful();
            $this->assertSame(0, Eingang::query()->count());   // ohne Einstellung aus
            config(['codex.intake_folder' => $root]);
            $this->artisan('codex:eingang')->assertSuccessful();
            $item = Eingang::query()->sole();
            $this->assertSame(['folder', '# Konzept', null], [$item->getAttribute('source'), $item->text_markdown, $item->getAttribute('created_by_id')]);
            $this->assertSame([], File::files("{$own}/in-arbeit"));
            $left = collect(File::allFiles($root))->map(fn ($f): string => $f->getRelativePathname())->sort()->values()->all();
            $this->assertSame(['gibt-es-nicht/a.pdf', 'ps-truellikon/abgelehnt/falsch.pdf', 'ps-truellikon/abgelehnt/kaputt.zip', 'ps-truellikon/erledigt/Konzept Mittagstisch Musterwil.md', 'ps-truellikon/erledigt/Konzept Mittagstisch Musterwil.pdf', 'ps-truellikon/frisch.pdf', 'ps-truellikon/notiz.txt'], $left);
            $this->artisan('codex:eingang')->assertSuccessful();
            $this->assertSame(1, Eingang::query()->count());
        } finally {
            File::deleteDirectory($root);
        }
    }

    public function test_fremde_sammlung_und_leserolle_kommen_nicht_heran(): void
    {
        $this->upload('Konzept X.pdf', $this->pdf('d'));
        $item = Eingang::query()->sole();
        $this->get("/redaktion/sammlungen/sek-buelach/eingang/{$item->id}/pdf")->assertNotFound();
        $this->put("/redaktion/sammlungen/sek-buelach/eingang/{$item->id}", $this->entry($item))->assertNotFound();
        $this->get(self::URL."/{$item->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs(User::factory()->withTwoFactor()->create());
        $this->get(self::URL)->assertForbidden();
        $this->upload('Y.pdf', $this->pdf('e'))->assertForbidden();
    }

    /** @return array<string, string|null> */
    private function entry(Eingang $item): array
    {
        return ['title' => $item->title, 'order_number' => $item->order_number, 'section_id' => $item->section_id, 'act_type' => $item->act_type, 'document_class' => $item->document_class, 'valid_from' => $item->valid_from];
    }

    /** @return TestResponse<Response> */
    private function upload(string $name, string $content): TestResponse
    {
        return $this->post(self::URL, ['datei' => UploadedFile::fake()->createWithContent($name, $content)], ['Accept' => 'application/json']);
    }

    private function fixture(): string
    {
        return (string) file_get_contents(base_path('tests/Fixtures/reglement.pdf'));
    }

    private function pdf(string $mark): string
    {
        return "%PDF-1.4\n%{$mark}\n";
    }

    /** Erlass, dessen Titel im Bestand noch der Dateiname ist: Nummer, Datum, Kürzel, Titel */
    private function actWithCurrent(): Erlass
    {
        return Erlass::query()->where('publisher_id', $this->publisher->id)->where('title', 'like', '100.02-%')->sole();
    }
}
