<?php

namespace Tests\Feature;

use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use App\Models\Rubrik;
use App\Models\User;
use App\Sammlung\PdfText;
use App\Sammlung\Texterkennung;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia;
use Tests\BestandTestCase;

/** Text aus PDF (#35): auslesen, prüfen, freigeben; öffentlich erst danach und mit Hinweis auf das PDF. */
final class TextAusPdfTest extends BestandTestCase
{
    private const URL = '/redaktion/sammlungen/ps-truellikon/erlasse';

    protected function setUp(): void
    {
        parent::setUp();
        if (! PdfText::available()) {
            $this->markTestSkipped('pdftotext (poppler) fehlt.');
        }
        Storage::fake('erlasse');
        $this->actingAs(User::factory()->editor()->create());
    }

    public function test_gliederung_absaetze_und_trennstriche(): void
    {
        $result = PdfText::extract((string) file_get_contents(base_path('tests/Fixtures/reglement.pdf')));
        $this->assertNotNull($result);
        $this->assertSame([5, false], [$result['seiten'], $result['scan']]);
        $text = $result['markdown'];
        $this->assertStringStartsWith("# Reglement über die Benützung der Schulanlagen\n\nvom 12. März 2024\n\n", $text);
        foreach (["## I. Allgemeine Bestimmungen\n\n### Art. 1 Zweck\n\nDieses Reglement", '¹ Es gilt für alle Schulanlagen', '- a) die Hausordnung;', '## II. Benützung', 'Schul- und Sportanlagen, soweit', '### Art. 14 Inkrafttreten'] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        foreach (['Schule Musterwil', 'Benützungsreglement 1', "\u{2010}"] as $unexpected) {
            $this->assertStringNotContainsString($unexpected, $text);
        }
        $this->assertNull(PdfText::extract("%PDF-1.4\nkaputt"));
    }

    /** Satz der Zürcher Gesetzessammlung (#55): Titel der Paragrafen klein in einer Spalte neben dem Text */
    public function test_randtitel_werden_titel_der_paragrafen(): void
    {
        $text = PdfText::extract((string) file_get_contents(base_path('tests/Fixtures/zhlex.pdf')), sideTitles: true)['markdown'] ?? '';
        $this->assertStringStartsWith("# Musterschulgesetz (MSG)\n\n(vom 7. Februar 2025)[^1]", $text);
        foreach (["### § 1. Gegenstand, Geltungsbereich\n\n¹ Dieses Gesetz regelt", "\n\n² Das Gesetz gilt", "### § 2. Bildungs- und Erziehungsaufgaben[^2]\n\nDie Volksschule erzieht zu einem Verhalten, das sich an christlichen", "### § 3 a. Personendaten a. Im Allgemeinen[^2][^1],[^5]\n\n¹ Die zuständigen", "### § 4. b. Meldepflichten\n\nBei einem", "bisherige Recht.[^3]\n\n## C. Schlussbestimmungen[^4]\n\n### § 6 e. c. Massnahmen\n\n", "- a. durch die Schulleitung\n\n- 1. Aussprache,\n\n- 2.[^5] schriftlicher Verweis nach Vollendung des 55. Altersjahres.", "- 5. Das Gesetz über die Schulen und Horte,\n\n- 6. das Reglement."] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        $this->assertStringContainsString("[^1]: OS 81, 194; Begründung siehe Amtsblatt.\n\n[^2]: Fassung", $text);
        // auch die Seite, auf der nur Fussnoten stehen
        $this->assertSame(range(1, 29), array_map(intval(...), preg_match_all('/^\[\^(\d+)\]: \S.*\.$/m', $text, $m) > 0 ? $m[1] : []));
        $this->assertStringContainsString('[^29]: Eingefügt durch Gesetz vom 29. April 2026, in Kraft seit 1. August 2026 (OS 81, 229).', $text);
        $this->assertStringNotContainsString('135', $text);
        $this->assertStringNotContainsString('999.100', $text);
        $this->assertSame(1, substr_count($text, 'Musterschulgesetz'));
    }

    public function test_inhaltsverzeichnis_hinterlaesst_keine_leeren_artikel(): void
    {
        $text = PdfText::extract((string) file_get_contents(base_path('tests/Fixtures/inhaltsverzeichnis.pdf')))['markdown'] ?? '';
        $this->assertStringStartsWith("# REGLEMENT\n\nSchulgemeinde Musterwil\n\n## A. Allgemeines\n\n### Art. 1 Zweck\n\nDieses Reglement", $text);
        $this->assertStringContainsString("- die Mitarbeitenden der Schule\n\n### Art. 4 Finanzen\n\nDie Schule führt", $text);
        $this->assertStringContainsString("\n\n11 Übertragung, Ausgleich", $text);
        $this->assertStringContainsString('TRÄGERGEMEINDEN', $text);
        $this->assertStringNotContainsString('Seite', $text);
        $this->assertSame([4, 1, 1], [substr_count($text, '### Art. '), substr_count($text, 'I. Organisation'), substr_count($text, '2.1. Schulleitung')]);
    }

    /** Eine kleine Datei mit sehr vielen Seiten darf weder Speicher noch Zeit aufbrauchen */
    public function test_riesige_pdf_werden_abgebrochen(): void
    {
        $stream = (string) gzcompress(str_repeat("BT /F1 10 Tf 50 700 Td (Eine Zeile) Tj ET\n", 40));
        $objects = ['<</Type/Catalog/Pages 2 0 R>>', '<</Type/Pages/Count 3000/Kids['.implode(' ', array_map(fn (int $i): string => "{$i} 0 R", range(5, 3004))).']>>', '<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>',
            '<</Length '.strlen($stream)."/Filter/FlateDecode>>stream\n{$stream}\nendstream", ...array_fill(0, 3000, '<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 3 0 R>>>>>>')];
        $pdf = "%PDF-1.4\n";
        $offsets = '';
        foreach ($objects as $i => $object) {
            $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n{$offsets}trailer<</Size {$size}/Root 1 0 R>>\nstartxref\n".strrpos($pdf, 'endobj')."\n%%EOF";
        $before = memory_get_usage();
        $this->assertNull(PdfText::extract($pdf));
        $this->assertLessThan(30_000_000, memory_get_usage() - $before);
    }

    public function test_fussnoten_im_leitfaden(): void
    {
        $text = PdfText::extract((string) file_get_contents(public_path('quellen/leitfaden_systematische_rechtssammlung.pdf')))['markdown'] ?? '';
        $this->assertStringContainsString('Dokument in der SR eine eindeutige Nummer', $text);
        $this->assertStringContainsString("\n\n---\n\n[^1]: § 7 Abs. 2 GG.", $text);
        $this->assertStringContainsString("- Sämtliche Schulgemeinden\n\n- Zweckverbände", $text);
    }

    /** Begriffsliste, Tabelle, lose Verweiszahl (#81); Spaltensatz bleibt Fliesstext */
    public function test_tabellen_und_begriffslisten(): void
    {
        $pdf = (string) file_get_contents(base_path('tests/Fixtures/tabellen.pdf'));
        foreach ([false, true] as $sideTitles) {
            $text = PdfText::extract($pdf, $sideTitles)['markdown'] ?? '';
            foreach (["- Regelklasse: Klasse, in der die Schülerinnen und Schüler einer Stufe gemeinsam unterrichtet werden, auch wenn sie mehrere Jahrgänge umfasst.\n\n- Förderplan: schriftliche",
                "\n\n| Anlage | Einheimische | Auswärtige |\n| Turnhalle | 20.00 | 45.00 |\n| Singsaal | 15.00 | 30.00 |\n| Schulküche | 25.00 | 50.00 |\n\n### § 3. Zuständigkeit",
                'Ausführungsbestimmungen[^1] und regelt', "Eingang behandelt.\n\nDie Schulleitung führt ein Verzeichnis der Anlagen und veröffentlicht", '[^1]: Fassung gemäss Beschluss'] as $expected) {
                $this->assertStringContainsString($expected, $text);
            }
        }
        // Echter Leitfaden: saubere Tabelle mit drei Spalten; jene mit Aufzählungen in den Zellen bleibt, wie sie ist
        $text = PdfText::extract((string) file_get_contents(public_path('quellen/leitfaden_systematische_rechtssammlung.pdf')))['markdown'] ?? '';
        $this->assertStringContainsString("\n| Bau- und Zonenordnung[^15] | Geschäftsreglement der Baukommission |  |\n", $text);
        $this->assertStringContainsString("\n| Polizeiverordnung |  | Sicherheitskonzept für Veranstaltungen |\n", $text);
        $this->assertStringContainsString("\n\n- Statuten von Zweckverbänden\n\n", $text);
    }

    /** Ersterfassung (#51): alle Dokumente einer Sammlung, nur Entwürfe, ein Fehler hält die übrigen nicht auf */
    public function test_texte_einer_ganzen_sammlung(): void
    {
        Sleep::fake();
        Http::fakeSequence()->push((string) file_get_contents(base_path('tests/Fixtures/reglement.pdf')))->push('<html>weg</html>')->whenEmpty(Http::response('', 404));
        $this->artisan('codex:texte', ['sammlung' => 'ps-truellikon', '--hoechstens' => 3])->expectsOutputToContain('1 von 3 Texten')->assertSuccessful();
        $version = Fassung::query()->whereNotNull('text_draft')->sole();
        $this->assertSame([null, 5], [$version->text_markdown, $version->getAttribute('page_count')]);
        $this->assertStringContainsString('### Art. 1 Zweck', (string) $version->text_draft);
        $this->artisan('codex:texte', ['sammlung' => 'gibt-es-nicht'])->assertFailed();
    }

    public function test_erstellen_pruefen_freigeben_zurueckziehen(): void
    {
        [$act, $version] = $this->uploaded();
        $url = self::URL."/{$act->id}/fassungen/{$version->id}/text";
        $public = '/dokument/'.rawurlencode($act->act_key);
        $this->post($url)->assertRedirect($url);
        $this->get($url)->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/text')->where('stand', 'entwurf')->where('text', fn (string $t): bool => str_contains($t, '### Art. 1 Zweck')));
        // Entwurf ist nirgends öffentlich
        $this->get($public)->assertInertia(fn (AssertableInertia $p) => $p->component('dokument')->where('text', null));
        $this->getJson("/api/v1/act-versions/{$version->id}/text")->assertNotFound();

        $this->put($url, ['text' => "# Reglement\r\n\r\n### Art. 1 Zweck\r\n\r\nGeprüft.", 'freigeben' => true])->assertSessionHasNoErrors();
        $this->get($public)->assertInertia(fn (AssertableInertia $p) => $p->where('text.text', "# Reglement\n\n### Art. 1 Zweck\n\nGeprüft.")->where('hinweis', true)->where('erstellt', true));
        $this->getJson("/api/v1/act-versions/{$version->id}/text")->assertOk()->assertJsonPath('data.text_origin', 'generated')->assertJsonPath('data.outline', ['Ingress', 'Art. 1']);
        $this->get("{$public}/{$version->id}.md")->assertOk()->assertSee('Geprüft.');
        // Kommunale Texte gehören nicht zu den Textfassungen des übergeordneten Rechts
        $this->getJson('/daten/texte')->assertOk()->assertJsonMissing(['titel' => $act->title]);
        $this->get('/texte')->assertOk();

        $this->delete($url)->assertSessionHasNoErrors();
        $this->get($public)->assertInertia(fn (AssertableInertia $p) => $p->where('text', null));
        $this->assertFalse((bool) $act->refresh()->getAttribute('has_full_text'));
    }

    public function test_scan_und_fremde_sammlung(): void
    {
        [$act, $version] = $this->uploaded("%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj trailer<</Root 1 0 R>>\n%%EOF");
        $url = self::URL."/{$act->id}/fassungen/{$version->id}/text";
        $this->from('/redaktion')->post($url)->assertSessionHasErrors('text');
        $other = User::factory()->editor()->create();
        $other->publishers()->attach(Publisher::query()->where('publisher_key', 'pg-meilen')->value('id'));
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->actingAs($other)->put($url, ['text' => 'x', 'freigeben' => true])->assertForbidden();
    }

    /** Texterkennung (#90): Überschrift grösser als die Grundschrift, unsichere Einzelzeichen fallen weg; braucht kein Tesseract */
    public function test_ergebnis_der_texterkennung_wird_wie_ein_pdf_gelesen(): void
    {
        $word = fn (int $x, string $text, int $sure = 95): string => "<span class='ocrx_word' id='w' title='bbox {$x} 0 ".($x + 90)." 40; x_wconf {$sure}'>{$text}</span>";
        $line = fn (int $y, int $size, string $words): string => "<span class='ocr_line' title=\"bbox 300 {$y} 2000 ".($y + 50)."; baseline 0 0; x_size {$size}; x_descenders 9\">{$words}</span>";
        $pages = Texterkennung::layout([$line(300, 80, $word(300, 'Reglement')).$line(500, 41, $word(300, 'Gilt').$word(400, 'f&uuml;r').$word(500, '|', 5)).$line(560, 47, $word(300, 'alle').$word(400, 'Schulen.')), '']);
        $this->assertCount(2, $pages);
        preg_match_all('~yMin="([\d.]+)" xMax="[\d.]+" yMax="([\d.]+)">([^<]*)~', $pages[0], $found, PREG_SET_ORDER);
        $this->assertSame(['Reglement', 'Gilt', 'f&uuml;r', 'alle', 'Schulen.'], array_column($found, 3));
        $sizes = array_map(fn (array $w): float => round((float) $w[2] - (float) $w[1], 1), $found);
        $this->assertGreaterThan($sizes[1] * 1.5, $sizes[0]);
        $this->assertEqualsWithDelta($sizes[1], $sizes[4], 0.11);
        $this->assertSame([''], Texterkennung::layout(['']));
    }

    /** Zwei erfundene Seiten als Bild: Entwurf mit Gliederung und Hinweis, öffentlich erst nach der Freigabe */
    public function test_scan_mit_texterkennung(): void
    {
        $pdf = (string) file_get_contents(base_path('tests/Fixtures/scan.pdf'));
        $this->assertTrue(PdfText::extract($pdf)['scan'] ?? false);
        config()->set('codex.texterkennung', 'aus');
        $this->assertFalse(Texterkennung::available());
        $this->assertSame([true, false], array_values(array_intersect_key(PdfText::extractOrRecognize($pdf, 60) ?? [], ['scan' => 0, 'erkannt' => 0])));
        config()->set('codex.texterkennung', 'tesseract');
        if (! Texterkennung::available()) {
            $this->markTestSkipped('tesseract fehlt.');
        }
        $this->assertNull(Texterkennung::read($pdf, 201, 60));
        $this->assertNull(Texterkennung::read($pdf, 2, 0));

        [$act, $version] = $this->uploaded($pdf);
        $url = self::URL."/{$act->id}/fassungen/{$version->id}/text";
        $this->post($url)->assertSessionHasNoErrors()->assertRedirect($url);
        $draft = (string) $version->refresh()->text_draft;
        foreach (['### Art. 5 Bestimmung Nummer 5', '- a) die Hausordnung;', '- b) die Gebühren gemäss Anhang.', 'Die Schulpflege regelt die Benützung'] as $expected) {
            $this->assertStringContainsString($expected, $draft);
        }
        $this->assertNull($version->text_markdown);

        // Auf Verlangen auch ohne Scan (#81); scheitert das, bleibt der Entwurf
        $normal = (string) file_get_contents(base_path('tests/Fixtures/tabellen.pdf'));
        $this->assertFalse(PdfText::extractOrRecognize($normal, 60)['erkannt'] ?? true);
        $this->assertStringContainsString('Turnhalle', PdfText::extractOrRecognize($normal, 60, true)['markdown'] ?? '');
        $this->post($url, ['texterkennung' => true])->assertSessionHasNoErrors();
        config()->set('codex.texterkennung', 'aus');
        $this->from('/redaktion')->post($url, ['texterkennung' => true])->assertSessionHasErrors('text');
        $this->assertNotNull($version->refresh()->text_draft);
        $this->get('/dokument/'.rawurlencode($act->act_key))->assertInertia(fn (AssertableInertia $p) => $p->where('text', null));
    }

    public function test_unterschied_zur_fassung_davor(): void
    {
        [$act, $first] = $this->uploaded();
        $old = "### Art. 1 Zweck\n\nDas Reglement regelt die Benützung der Anlagen.";
        $this->put(self::URL."/{$act->id}/fassungen/{$first->id}/text", ['text' => $old, 'freigeben' => true])->assertSessionHasNoErrors();
        $this->post(self::URL."/{$act->id}/fassungen", ['datei' => UploadedFile::fake()->createWithContent('b.pdf', "%PDF-1.4\nb"), 'textdatei' => UploadedFile::fake()->createWithContent('b.md', str_replace('Anlagen', 'Schulanlagen', $old)), 'valid_from' => '2026-09-01', 'publizieren' => true])->assertSessionHasNoErrors();
        $this->get('/dokument/'.rawurlencode($act->act_key))->assertInertia(fn (AssertableInertia $p) => $p->where('text.delta.zusammenfassung.geaendert', 1)->where('erstellt', false)->has('fassungen', 2));
    }

    /** @return array{Erlass, Fassung} */
    private function uploaded(?string $pdf = null): array
    {
        $section = Rubrik::query()->where('publisher_id', Publisher::query()->where('publisher_key', 'ps-truellikon')->value('id'))->firstOrFail();
        $this->post(self::URL, ['title' => 'Benützung Testanlagen', 'section_id' => $section->id, 'act_type' => 'authority_act', 'document_class' => 'A', 'publizieren' => true, 'valid_from' => '2024-08-01',
            'datei' => UploadedFile::fake()->createWithContent('a.pdf', $pdf ?? (string) file_get_contents(base_path('tests/Fixtures/reglement.pdf')))])->assertSessionHasNoErrors();
        $act = Erlass::query()->where('title', 'Benützung Testanlagen')->firstOrFail();

        return [$act, Fassung::query()->where('legal_act_id', $act->id)->firstOrFail()];
    }
}
