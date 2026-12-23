<?php

namespace App\Nachfuehrung;

use App\Bestand\Felder;
use App\Models\Erlass;
use App\Sammlung\PdfText;
use Dom\Element;
use Dom\HTMLDocument;
use RuntimeException;

/** Neue Nachträge der Zürcher Gesetzessammlung (ZH-Lex): Suche nach der Ordnungsnummer, Seite des Erlasses, «Historie Nachtragsnr.». */
final class Zhlex
{
    private const BASE = 'https://www.zh.ch';

    private const SEARCH = '/de/politik-staat/gesetze-beschluesse/gesetzessammlung/_jcr_content/main/lawcollectionsearch_312548694.zhweb-zhlex-ls.zhweb-cache.json';

    /** @return list<array{nummer: string, seite: string}> alle Nachträge des geltenden Erlasses */
    public function versions(Erlass $act): array
    {
        $number = trim(str_replace('LS', '', (string) $act->getAttribute('citation')));
        $found = json_decode(Abruf::get(self::BASE.self::SEARCH, ['referenceNumber' => $number, 'page' => '1']), true)['data'] ?? throw new RuntimeException('Unerwartete Antwort von ZH-Lex.');
        $hits = array_values(array_filter($found, fn (array $h): bool => $h['referenceNumber'] === $number));
        $hit = array_find($hits, fn (array $h): bool => ($h['withdrawalDate'] ?? '') === '') ?? $hits[0] ?? throw new RuntimeException("LS {$number}: nicht gefunden.");
        $out = [];
        foreach ($this->page((string) $hit['link'])->querySelectorAll('a[href*="/zhlex-ls/erlass-"]') as $link) {
            if (preg_match('/^\s*(\d{3})\b.*\(/su', (string) $link->textContent, $m) === 1) {
                $out[$m[1]] = ['nummer' => $m[1], 'seite' => self::absolute((string) $link->getAttribute('href'))];
            }
        }

        return array_values($out);
    }

    /**
     * Der Text ist aus dem PDF ausgelesen und darum ein Entwurf, den die Redaktion am Original prüft.
     *
     * @param  array{nummer: string, seite: string}  $version
     * @return array<string, mixed>
     */
    public function fetch(array $version): array
    {
        $page = $this->page($version['seite']);
        $fields = self::fields($page);
        $from = Felder::isoDate($fields['Publikationsdatum'] ?? '') ?? throw new RuntimeException("Nachtrag {$version['nummer']}: Publikationsdatum fehlt.");
        $values = [
            'label' => "Nachtrag {$version['nummer']}", 'supplement_number' => $version['nummer'], 'published_on' => $from, 'valid_from' => $from, 'source_url' => $version['seite'], 'file_type' => 'PDF',
            'extra' => ['quelle' => 'ZH-Lex', 'erlassdatum' => $fields['Erlassdatum'] ?? null, 'inkraft' => $fields['Inkraftsetzungsdatum'] ?? null],
        ];
        $html = $page->saveHtml();
        if (preg_match('/OpenAttachment\?Open&(?:amp;)?docid=([0-9A-F]+)&(?:amp;)?file=([^"&]+)/', $html, $m) !== 1) {
            return $values;
        }
        $pdf = Abruf::get("https://www.notes.zh.ch/appl/zhlex_r.nsf/WebView/{$m[1]}/\$File/{$m[2]}");
        $read = str_starts_with($pdf, '%PDF-') ? PdfText::extract($pdf, sideTitles: true) : null;

        return $read === null ? $values : [...$values, 'file_sha256' => hash('sha256', $pdf), 'page_count' => $read['seiten'], 'text_draft' => $read['scan'] ? null : $read['markdown']];
    }

    private function page(string $path): HTMLDocument
    {
        return HTMLDocument::createFromString(Abruf::get(self::absolute($path)), LIBXML_NOERROR, 'UTF-8');
    }

    private static function absolute(string $path): string
    {
        return str_starts_with($path, '/') ? self::BASE.$path : $path;
    }

    /** @return array<string, string> Bezeichnung → Wert; auf der Seite folgen sie sich als Textzeilen */
    private static function fields(HTMLDocument $page): array
    {
        $lines = [];
        $collect = function (Element $e) use (&$collect, &$lines): void {
            foreach ($e->childNodes as $child) {
                if ($child instanceof Element) {
                    $collect($child);
                } elseif (($text = trim((string) $child->textContent)) !== '') {
                    $lines[] = $text;
                }
            }
        };
        $main = $page->querySelector('main');
        if ($main !== null) {
            $collect($main);
        }
        $out = [];
        foreach (['Erlassdatum', 'Inkraftsetzungsdatum', 'Aufhebungsdatum', 'Publikationsdatum'] as $name) {
            $at = array_search($name, $lines, true);
            if ($at !== false && isset($lines[$at + 1])) {
                $out[$name] = $lines[$at + 1];
            }
        }

        return $out;
    }
}
