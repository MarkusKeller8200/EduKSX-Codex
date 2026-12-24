<?php

namespace App\Sammlung;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Text aus einem PDF als gegliedertes Markdown (#35, CX9). Läuft mit poppler auf dem eigenen Server, kein Dienst von
 * aussen. Das Ergebnis ist ein Vorschlag: Ein Mensch prüft und gibt ihn frei (CX11).
 *
 * @phpstan-type Zeile array{text: string, left: float, right: float, top: float, bottom: float, height: float}
 * @phpstan-type Wort array{text: string, left: float, top: float, bottom: float, height: float, right: float}
 */
final class PdfText
{
    private const SECONDS = 40;

    private const MEMORY = 512 * 1024 * 1024;

    /** Weniger Zeichen je Seite: vermutlich ein Scan */
    private const SCAN = 80;

    /** Grenzen gegen Dateien, die ausgepackt riesig werden; eine Rechtssammlung liegt weit darunter */
    private const MAX_PAGES = 1000;

    private const MAX_LINES = 100_000;

    private const MAX_PAGE_BYTES = 8_000_000;

    private const RAISED = ['0' => '⁰', '1' => '¹', '2' => '²', '3' => '³', '4' => '⁴', '5' => '⁵', '6' => '⁶', '7' => '⁷', '8' => '⁸', '9' => '⁹'];

    /** Bindestrich am Zeilenende bleibt vor diesen Wörtern («Schul- und Sportanlagen»). */
    private const JOINERS = '/^(und|oder|bzw|sowie|beziehungsweise|resp|noch|bis|als|wie)\b/u';

    private const BULLET = '(?:[•▪■●○–—-]|\x{2212}|[\x{E000}-\x{F8FF}])';

    /** Nummer oder Zeichen, das im PDF oft als eigene Zeile links vom Text steht */
    private const LABEL = '/^(?:'.self::BULLET.'|\d{1,2}[.)]?|\d{1,2}(?:\.\d{1,2}){1,3}\.?|[a-z]{1,2}[.)]|[A-Z]\.|[IVX]{1,5}\.|(?:Art\.|Artikel|§)\s*\d+\s?[a-z]?\.?)$/u';

    /** Zeile eines Inhaltsverzeichnisses: Punkte bis zur Seitenzahl */
    private const LEADER = '/\.{4,}\s*\d*$|(?:\s\.){4,}\s*\d*$/u';

    /** Zürcher Gesetzessammlung: Ordnungsnummer und Fusszeile «1. 1. 22 - 115» */
    private const FRAME = '/^\d{2,3}(?:\.\d+)+$|^(?:\d{1,3} )?\d{1,2}\. ?\d{1,2}\. ?\d{2} [-–] \d{1,3}(?: \d{1,3})?$/u';

    private const ARTICLE = '/^(?:(Art\.|Artikel|§)\s*(\d+)\s?([a-z](?:bis|ter|quater)?(?![\p{L}])|bis\b|ter\b|quater\b)?\.?)(?:\s+(.*))?$/u';

    public static function available(): bool
    {
        return (new ExecutableFinder)->find('pdftotext') !== null;
    }

    /**
     * @param  bool  $sideTitles  Satz der Zürcher Gesetzessammlung: Titel der Paragrafen klein in einer Spalte neben dem Text
     * @return array{markdown: string, seiten: int, scan: bool}|null null = nicht lesbar
     */
    public static function extract(string $pdf, bool $sideTitles = false): ?array
    {
        $binary = (new ExecutableFinder)->find('pdftotext');
        if ($binary === null) {
            return null;
        }
        // Speichergrenze für das Programm; prlimit gehört zu jedem Debian
        $limit = (new ExecutableFinder)->find('prlimit');
        $process = new Process([...($limit === null ? [] : [$limit, '--as='.self::MEMORY]), $binary, '-enc', 'UTF-8', '-bbox-layout', '-', '-'], input: $pdf, timeout: self::SECONDS);
        $process->disableOutput();
        $pages = [];
        $known = ['heights' => [], 'width' => 0.0];
        $lines = 0;
        $buffer = '';
        try {
            // Seite um Seite lesen, damit nie die ganze Ausgabe im Speicher liegt
            $process->run(function (string $type, string $chunk) use (&$pages, &$lines, &$buffer, &$known, $process, $sideTitles): void {
                if ($type !== Process::OUT || $lines > self::MAX_LINES) {
                    return;
                }
                $from = max(0, strlen($buffer) - 7);
                $buffer .= $chunk;
                while (($end = strpos($buffer, '</page>', $from)) !== false) {
                    $page = substr($buffer, 0, $end);
                    $pages[] = $found = self::page($page, $sideTitles, $known);
                    $lines = mb_check_encoding($page, 'UTF-8') ? $lines + count($found) : PHP_INT_MAX;
                    $buffer = substr($buffer, $end + 7);
                    $from = 0;
                }
                if (strlen($buffer) > self::MAX_PAGE_BYTES || $lines > self::MAX_LINES || count($pages) > self::MAX_PAGES) {
                    $lines = PHP_INT_MAX;   // was noch kommt, bleibt ungelesen
                    $process->signal(9);
                }
            });
        } catch (ProcessTimedOutException) {
            return null;
        }
        if (! $process->isSuccessful()) {
            return null;
        }
        $count = max(1, count($pages));
        $chars = array_sum(array_map(fn (array $page): int => array_sum(array_map(fn (array $l): int => mb_strlen($l['text']), $page)), $pages));

        return ['markdown' => self::markdown($pages, $sideTitles ? array_key_first($known['heights']) : null), 'seiten' => $count, 'scan' => $chars < self::SCAN * $count];
    }

    /**
     * Wie extract(), bei einem Scan mit Texterkennung (#90). Das dauert einige Sekunden je Seite, darum nur auf Verlangen.
     *
     * @param  int  $seconds  so lange darf die Texterkennung dauern
     * @param  bool  $always  auch ohne Scan, z. B. wenn dem Text im PDF Ziffern fehlen (#81)
     * @return array{markdown: string, seiten: int, scan: bool, erkannt: bool}|null null = nicht lesbar
     */
    public static function extractOrRecognize(string $pdf, int $seconds, bool $always = false): ?array
    {
        $read = self::extract($pdf);
        if ($read === null || ! $read['scan'] && ! $always) {
            return $read === null ? null : [...$read, 'erkannt' => false];
        }
        $pages = Texterkennung::read($pdf, $read['seiten'], $seconds);
        if ($pages === null) {
            return [...$read, 'erkannt' => false];
        }
        $known = ['heights' => [], 'width' => 0.0];
        $markdown = self::markdown(array_map(function (string $page) use (&$known): array {
            return self::page($page, false, $known);
        }, $pages), null);

        return ['markdown' => $markdown, 'seiten' => $read['seiten'], 'scan' => $markdown === '', 'erkannt' => $markdown !== ''];
    }

    /**
     * Zeilen einer Seite in Lesereihenfolge mit Lage und Schrifthöhe.
     *
     * @param  array{heights: array<array-key, int>, width: float}  $known  Schrifthöhen und Breite der Textspalte aus den Seiten davor
     * @return list<Zeile>
     */
    private static function page(string $page, bool $sideTitles, array &$known): array
    {
        $rows = [];
        preg_match_all('~<line [^>]*>(.*?)</line>~s', $page, $found);
        foreach ($found[1] as $inner) {
            preg_match_all('~<word xMin="([\d.-]+)" yMin="([\d.-]+)" xMax="([\d.-]+)" yMax="([\d.-]+)">(.*?)</word>~s', $inner, $words, PREG_SET_ORDER);
            $words = array_map(fn (array $w): array => ['left' => (float) $w[1], 'top' => (float) $w[2], 'right' => (float) $w[3], 'bottom' => (float) $w[4], 'height' => (float) $w[4] - (float) $w[2],
                'text' => trim((string) preg_replace('/[\x{AD}\x00-\x08]/u', '', html_entity_decode($w[5], ENT_QUOTES | ENT_XML1, 'UTF-8')))], $words);
            $words = array_values(array_filter($words, fn (array $w): bool => $w['text'] !== ''));
            // Gedrehter Text (Register am Rand) gehört nicht zum Erlass
            if ($words !== [] && ! array_all($words, fn (array $w): bool => mb_strlen($w['text']) > 3 && 0.6 * $w['height'] > $w['right'] - $w['left'])) {
                $rows[] = $words;
            }
        }
        if ($sideTitles) {
            // Nur am Rand der Seite: «20.00» in einer Tabelle sieht aus wie eine Ordnungsnummer
            $tops = array_map(fn (array $row): float => $row[0]['top'], $rows);
            [$first, $last] = [min([INF, ...$tops]), max([0.0, ...$tops])];
            $rows = array_values(array_filter($rows, fn (array $row): bool => preg_match(self::FRAME, implode(' ', array_column($row, 'text'))) !== 1
                || $row[0]['top'] > $first + 2 * $row[0]['height'] && $row[0]['top'] < $last - 2 * $row[0]['height']));
        }
        $rows = self::withMarks($rows);
        [$rows, $titles] = $sideTitles && $rows !== [] ? self::sideColumn($rows, $known) : [$rows, []];

        return self::withSideTitles(PdfTabelle::merge(self::withLabels(array_map(self::line(...), $rows)), array_merge(...array_map(self::cells(...), $rows))), $titles);
    }

    /**
     * Hochgestellte Zahlen, die poppler als eigene Zeile liefert, an das Wort davor setzen (#81); links vom Text sind es Absatznummern.
     *
     * @param  list<non-empty-list<Wort>>  $rows
     * @return list<non-empty-list<Wort>>
     */
    private static function withMarks(array $rows): array
    {
        foreach ($rows as $i => $mark) {
            if (count($mark) > 1 || preg_match('/^\d{1,2}[.,;:]?$/', $mark[0]['text']) !== 1) {
                continue;
            }
            $mark = $mark[0];
            foreach ($rows as $k => $row) {
                if ($k === $i) {
                    continue;
                }
                $at = array_find_key($row, fn (array $w): bool => $mark['height'] < 0.85 * $w['height'] && $mark['bottom'] < $w['bottom'] - 0.1 * $w['height'] && $mark['bottom'] > $w['top'] + 0.2 * $w['height']
                    && $mark['top'] > $w['top'] - 0.5 * $w['height'] && $mark['left'] > $w['right'] - 1 && $mark['left'] < $w['right'] + 0.25 * $w['height']);
                if ($at !== null) {
                    array_splice($rows[$k], $at + 1, 0, [$mark]);
                    unset($rows[$i]);

                    break;
                }
            }
        }

        return array_values($rows);
    }

    /**
     * @param  non-empty-list<Wort>  $words
     * @return Zeile
     */
    private static function line(array $words): array
    {
        $height = max(array_column($words, 'height'));
        $text = '';
        // Hochgestellte Zahlen sind kleiner als der Text: am Anfang oder nach «§ 1.» die Absatznummer, sonst eine Fussnote
        foreach ($words as $i => $word) {
            $raised = count($words) > 1 && $word['height'] < 0.85 * $height && preg_match('/^(\d{1,2})([.,;:]?)$/', $word['text'], $m) === 1;
            $space = $i === 0 ? 0.0 : $word['left'] - $words[$i - 1]['right'];
            if ($raised && ($i === 0 || $m[1] === '1' && $space > 0.2 * $height && preg_match('/^\s*(?:§|Art\.|Artikel)\s*\d+\s?[a-z]?\.?(?:,?\x{1}\[\^\d+\])*$/u', $text) === 1)) {
                $text .= ' '.strtr($m[1], self::RAISED);
            } elseif ($raised) {
                $text .= "\u{1}[^{$m[1]}]{$m[2]}";
            } else {
                // Kapitälchen: grosser Anfangsbuchstabe ohne Abstand zum Rest («T RÄGERGEMEINDEN»)
                $joined = $i > 0 && $space < 0.02 * $height && preg_match('/^\p{Lu}$/u', $words[$i - 1]['text']) === 1 && preg_match('/^\p{Lu}{2}/u', $word['text']) === 1;
                // «1.   Aussprache»: Sprung nach der Nummer heisst Aufzählung, ein Wortabstand («55. Altersjahr») nicht
                $jump = $space > 0.5 * $height && preg_match('/^\s*\d{1,2}\.(?:,?\x{1}\[\^\d+\])*$/u', $text) === 1;
                $text .= ($joined ? '' : ' ').($jump ? "\u{3}" : '').$word['text'];
            }
        }

        $text = trim((string) preg_replace(['/\s*\x{1}/u', '/(?<=\])\s+(?=[.,;:])/u', '/\s+/u'], ['', '', ' '], $text));

        // gesperrt gesetzt: «R E G L E M E N T»
        return ['text' => preg_match('/^(?:\p{Lu} ){4,}\p{Lu}$/u', $text) === 1 ? str_replace(' ', '', $text) : $text,
            'left' => min(array_column($words, 'left')), 'right' => max(array_column($words, 'right')), 'top' => min(array_column($words, 'top')), 'bottom' => max(array_column($words, 'bottom')), 'height' => $height];
    }

    /**
     * Teile einer Zeile, die weit auseinander stehen: poppler fasst schmale Spalten einer Tabelle oft zusammen.
     *
     * @param  non-empty-list<Wort>  $words
     * @return list<Zeile>
     */
    private static function cells(array $words): array
    {
        $parts = [[$words[0]]];
        foreach (array_slice($words, 1) as $i => $word) {
            $last = count($parts) - 1;
            if (1.5 * $word['height'] < $word['left'] - $words[$i]['right'] && preg_match(self::LABEL, implode(' ', array_column($parts[$last], 'text'))) !== 1) {
                $parts[] = [$word];
            } else {
                $parts[$last][] = $word;
            }
        }

        return array_map(self::line(...), $parts);
    }

    /**
     * Wörter neben der Textspalte herauslösen; poppler hängt sie sonst an die Zeile, neben der sie stehen.
     *
     * @param  non-empty-list<non-empty-list<Wort>>  $rows
     * @param  array{heights: array<array-key, int>, width: float}  $known
     * @return array{list<non-empty-list<Wort>>, list<Zeile>} übrige Zeilen und Titel, mehrzeilige zusammengefügt
     */
    private static function sideColumn(array $rows, array &$known): array
    {
        $words = array_merge(...$rows);
        // Grundschrift ist die der Paragrafen; nach Zeichen gezählt gewännen am Schluss oft die Fussnoten
        foreach ($rows as $row) {
            if (str_starts_with($row[0]['text'], '§')) {
                $known['heights'][(string) round($row[0]['height'], 1)] = ($known['heights'][(string) round($row[0]['height'], 1)] ?? 0) + 1;
            }
        }
        if ($known['heights'] === []) {
            return [$rows, []];
        }
        arsort($known['heights']);
        $body = (float) array_key_first($known['heights']);
        // ohne Seitenzahl: Auf reinen Fussnotenseiten hat nur sie die Grösse des Textes
        $text = array_filter($words, fn (array $w): bool => abs($w['height'] - $body) < 0.07 * $body && ! ctype_digit($w['text']));
        if (count($text) < 5) {
            return [$rows, []];
        }
        $lefts = array_column($text, 'left');
        $rights = array_column($text, 'right');
        sort($lefts);
        sort($rights);
        // Blocksatz: der Rand der Spalte ist scharf; einzelne Ausreisser zählen nicht
        $left = $lefts[intdiv(count($lefts), 50)];
        $right = $rights[count($rights) - 1 - intdiv(count($rights), 50)];
        $known['width'] = max($known['width'], $right - $left);
        $right = max($right, $left + $known['width']);
        $side = [];
        foreach ($rows as $r => $row) {
            $beside = array_filter($row, fn (array $w): bool => $w['height'] < 0.93 * $body && ($w['left'] > $right + 4 || $w['right'] < $left - 4));
            // Eine hochgestellte Zahl allein ist kein Titel
            if (array_filter($beside, fn (array $w): bool => $w['height'] > 0.7 * $body) !== []) {
                array_push($side, ...$beside);
                $rows[$r] = array_values(array_diff_key($row, $beside));
            }
        }
        usort($side, fn (array $a, array $b): int => $a['bottom'] <=> $b['bottom']);
        $lines = [];
        foreach ($side as $word) {
            $last = array_key_last($lines);
            if ($last !== null && min($word['bottom'], $lines[$last][0]['bottom']) - max($word['top'], $lines[$last][0]['top']) > 0.3 * $word['height']) {
                $lines[$last][] = $word;
            } else {
                $lines[] = [$word];
            }
        }
        $titles = [];
        foreach ($lines as $words) {
            usort($words, fn (array $a, array $b): int => $a['left'] <=> $b['left']);
            $line = self::line($words);
            $last = array_key_last($titles);
            if ($last !== null && 0.6 * $line['height'] > $line['top'] - $titles[$last]['bottom']) {
                $titles[$last] = [...$titles[$last], 'text' => self::join($titles[$last]['text'], $line['text']), 'bottom' => $line['bottom']];
            } else {
                $titles[] = $line;
            }
        }

        return [array_values(array_filter($rows)), $titles];
    }

    /**
     * Titel aus der Randspalte an den Paragrafen auf gleicher Höhe, zwischen Marken; die übrigen als eigene Zeile.
     *
     * @param  list<Zeile>  $lines
     * @param  list<Zeile>  $titles
     * @return list<Zeile>
     */
    private static function withSideTitles(array $lines, array $titles): array
    {
        foreach ($titles as $title) {
            $below = count($lines);
            foreach ($lines as $i => $line) {
                if ($line['bottom'] > $title['top']) {
                    $below = min($below, $i);
                    if (abs($line['top'] - $title['top']) < 0.8 * $line['height'] && preg_match('/^(§§?\s*\d+(?:\s?[a-z]\b)?\.?(?:,?\[\^\d+\])*)(\s.*)?$/u', $line['text'], $m) === 1) {
                        $lines[$i]['text'] = "{$m[1]} \u{2}{$title['text']}\u{2}".($m[2] ?? '');

                        continue 2;
                    }
                }
            }
            array_splice($lines, $below, 0, [$title]);
        }

        return $lines;
    }

    /**
     * Aufzählungszeichen, Absatz- und Artikelnummern stehen im PDF oft als eigene Zeile daneben: zum Text rechts davon.
     *
     * @param  list<Zeile>  $lines
     * @return list<Zeile>
     */
    private static function withLabels(array $lines): array
    {
        foreach ($lines as $i => $label) {
            if (preg_match(self::LABEL, $label['text']) !== 1) {
                continue;
            }
            $best = null;
            foreach ($lines as $k => $line) {
                $sameRow = min($line['bottom'], $label['bottom']) - max($line['top'], $label['top']) > 0.4 * min($line['height'], $label['height']);
                if ($k !== $i && $line['text'] !== '' && $sameRow && $line['left'] > $label['left'] && ($best === null || $line['left'] < $lines[$best]['left'])) {
                    $best = $k;
                }
            }
            if ($best !== null) {
                $raised = preg_match('/^\d{1,2}$/', $label['text']) === 1 && $label['height'] < 0.85 * $lines[$best]['height'];
                $jump = preg_match('/^\d{1,2}\.$/', $label['text']) === 1 ? "\u{3}" : '';
                $lines[$best] = [...$lines[$best], 'text' => ($raised ? strtr($label['text'], self::RAISED) : $label['text'])." {$jump}".$lines[$best]['text'], 'left' => $label['left']];
                $lines[$i] = [...$label, 'text' => ''];
            }
        }

        return array_values(array_filter($lines, fn (array $l): bool => $l['text'] !== ''));
    }

    /**
     * Fussnoten: kleiner gesetzte Zeilen am Seitenende, beginnend mit einer Zahl.
     *
     * @param  list<Zeile>  $lines
     * @param  array<int, string>  $notes  Ergebnis
     * @return list<Zeile> übrige Zeilen
     */
    private static function withoutNotes(array $lines, float $body, array &$notes): array
    {
        $floor = max([0.0, ...array_column(array_filter($lines, fn (array $l): bool => $l['height'] >= 0.92 * $body && preg_match('/^\d{1,3}$/', $l['text']) !== 1), 'bottom')]);
        $small = array_filter($lines, fn (array $l): bool => $l['height'] < 0.92 * $body && $l['top'] >= $floor - 1);
        uasort($small, fn (array $a, array $b): int => $a['top'] <=> $b['top']);
        $number = null;
        foreach ($small as $i => $line) {
            if (preg_match('/^([\d⁰¹²³⁴⁵⁶⁷⁸⁹]{1,3})\s+(\S.*)$/u', $line['text'], $m) === 1) {
                $number = (int) strtr($m[1], array_flip(self::RAISED));
                $notes[$number] = $m[2];
            } elseif ($number !== null) {
                $notes[$number] = self::join($notes[$number], $line['text']);
            } else {
                continue;
            }
            unset($lines[$i]);
        }

        return array_values($lines);
    }

    /**
     * @param  list<list<Zeile>>  $pages
     * @param  int|string|null  $sections  Zürcher Gesetzessammlung: Schrifthöhe der Paragrafen
     */
    private static function markdown(array $pages, int|string|null $sections): string
    {
        $body = $sections === null ? self::bodyHeight($pages) : (float) $sections;
        $notes = [];
        $pages = array_map(function (array $lines) use ($body, &$notes): array {
            return self::withoutNotes($lines, $body, $notes);
        }, self::withoutMargins($pages, $sections === null ? null : 1.12 * $body));
        $blocks = [];
        $text = '';
        $before = $body;
        $heading = 0.0;   // Schrifthöhe des Titels, der gerade über mehrere Zeilen läuft
        $untitled = false;   // Artikel ohne Titel auf derselben Zeile
        foreach (self::spaced($pages, $body) as ['text' => $line, 'height' => $height, 'gap' => $gap, 'tight' => $tight]) {
            if (str_starts_with($line, PdfTabelle::MARK)) {
                $blocks = [...self::closed($blocks, $text), ...array_slice(explode(PdfTabelle::MARK, $line), 1)];
                $text = '';
                $heading = 0.0;
                $untitled = false;

                continue;
            }
            $item = $sections !== null && str_contains($line, "\u{3}");
            $line = str_replace("\u{3}", '', $line);
            // «§ 3.[^21] …», «D.[^56] Titel»: Die Fussnote der Nummer kommt hinter den Titel
            $mark = '';
            $original = $line;
            if (preg_match('/^((?:Art\.|Artikel|§)\s*\d+\s?[a-z]?\.?|[A-Z]\.|[IVX]{1,5}\.)(\[\^\d+\](?:,?\[\^\d+\])*)(?=\s|$)/u', $line, $m) === 1) {
                $mark = $m[2];
                $line = $m[1].mb_substr($line, mb_strlen($m[0]));
            }
            $large = $height > 1.12 * $body;
            if ($heading > 0.0 && $tight && abs($heading - $height) < 0.3 && preg_match(self::ARTICLE, $line) !== 1) {
                $blocks[] = self::join((string) array_pop($blocks), $line);

                continue;
            }
            $heading = 0.0;
            $changed = abs($height - $before) > 1;
            $before = $height;
            $ended = $text === '' || $gap === true || ($large && $changed) || preg_match('/[.:;!?»)]$/u', self::withoutMark($text)) === 1;
            if (preg_match(self::ARTICLE, $line, $m) === 1 && ($ended || $large || str_contains($line, "\u{2}") || $gap === null && self::opensPage($m[4] ?? '', $text)) && self::startsArticle($m[4] ?? '')) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $suffix = $m[3] ?? '';
                $name = $m[1] === '§' ? "§ {$m[2]}".($suffix === '' ? '' : " {$suffix}").'.' : "Art. {$m[2]}{$suffix}";
                $rest = trim($m[4] ?? '');
                if (preg_match('/^\x{2}([^\x{2}]*)\x{2}\s*(.*)$/u', $rest, $beside) === 1) {
                    [, $title, $text] = $beside;
                } else {
                    $title = self::isTitle($rest) ? $rest : '';
                    $text = $title === '' ? $rest : '';
                }
                $blocks[] = rtrim("### {$name} {$title}").$mark;
                $untitled = $rest === '';
                $heading = $large && $title !== '' ? $height : 0.0;

                continue;
            }
            if ($untitled) {
                $untitled = false;
                if (self::isTitle($line) && ! self::isHeading($line)) {
                    preg_match('/^(.*?)((?:\[\^\d+\])*)$/u', (string) array_pop($blocks), $m);
                    $blocks[] = ($m[1] ?? '')." {$line}".($m[2] ?? '');

                    continue;
                }
            }
            if (! $item && $ended && ($large && mb_strlen($line) <= 120 || self::isHeading($line))) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $blocks[] = ($blocks === [] ? '# ' : '## ').$line.$mark;
                $heading = $height;

                continue;
            }
            $line = $original;
            if ($gap === true) {
                $blocks = self::closed($blocks, $text);
                $text = '';
            }
            if (preg_match('/^'.self::BULLET.'\s+(.+)$/u', $line, $m) === 1) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $text = "- {$m[1]}";
            } elseif (preg_match('/^(?:[a-z]{1,2}[.)]|\d{1,2}\))\s+\S/u', $line) === 1) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $text = "- {$line}";
            } elseif ($item) {
                $blocks = self::closed($blocks, $text);
                $text = "- {$line}";
            } elseif (preg_match('/^[⁰¹²³⁴⁵⁶⁷⁸⁹]+\s/u', $line) === 1) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $text = $line;
            } elseif (preg_match('/^(\d)\s?(?=\p{Lu}|aufgehoben\b)/u', $line, $m) === 1 && $ended) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $text = strtr($m[1], self::RAISED).' '.mb_substr($line, mb_strlen($m[0]));
            } else {
                $text = self::join($text, $line);
            }
        }
        $blocks = self::closed($blocks, $text);
        $text = '';
        ksort($notes);
        // Gesetzessammlung: auch Fussnoten behalten, deren Verweis im Text nicht erkannt ist
        $used = array_filter($notes, fn (int $n): bool => $sections !== null || str_contains(implode($blocks), "[^{$n}]"), ARRAY_FILTER_USE_KEY);
        $out = implode("\n\n", $blocks);
        $out = (string) preg_replace_callback('/\[\^(\d+)\]/', fn (array $m): string => isset($used[(int) $m[1]]) ? $m[0] : strtr($m[1], self::RAISED), $out);

        return $used === [] ? $out : "{$out}\n\n---\n\n".implode("\n\n", array_map(fn (int $n, string $t): string => "[^{$n}]: {$t}", array_keys($used), $used));
    }

    /**
     * @param  list<string>  $blocks
     * @return list<string>
     */
    private static function closed(array $blocks, string $text): array
    {
        return $text === '' ? $blocks : [...$blocks, $text];
    }

    /**
     * Häufigste Schrifthöhe, gewichtet nach Zeichen: die Grundschrift.
     *
     * @param  list<list<Zeile>>  $pages
     */
    private static function bodyHeight(array $pages): float
    {
        $weight = [];
        foreach ($pages as $page) {
            foreach ($page as $line) {
                $key = (string) round($line['height'], 1);
                $weight[$key] = ($weight[$key] ?? 0) + mb_strlen($line['text']);
            }
        }
        arsort($weight);

        return (float) (array_key_first($weight) ?? 12);
    }

    /**
     * Ohne Kopf- und Fusszeilen, Seitenzahlen und Inhaltsverzeichnis.
     *
     * @param  list<list<Zeile>>  $pages
     * @param  float|null  $title  Zürcher Gesetzessammlung: grösser gesetzte Zeilen der ersten Seite sind der Titel, auch wenn er oben auf jeder Seite steht
     * @return list<list<Zeile>>
     */
    private static function withoutMargins(array $pages, ?float $title): array
    {
        $shape = fn (string $line): string => (string) preg_replace('/\d+/', '#', $line);
        $edge = [];
        $count = [];
        foreach ($pages as $p => $page) {
            uasort($page, fn (array $a, array $b): int => $a['top'] <=> $b['top']);
            $keys = array_keys($page);
            $edge[$p] = array_flip([...array_slice($keys, 0, 3), ...array_slice($keys, -3)]);
            foreach (array_unique(array_map(fn (int $k): string => $shape($page[$k]['text']), array_keys($edge[$p]))) as $text) {
                $count[$text] = ($count[$text] ?? 0) + 1;
            }
        }
        $limit = max(2, (int) ceil(count($pages) * 0.5));
        $out = [];
        foreach ($pages as $p => $page) {
            $leaders = array_filter($page, fn (array $l): bool => preg_match(self::LEADER, $l['text']) === 1);
            // Inhaltsverzeichnis: alles auf der Zeile der Punkte, dazu Nummern ohne Text und die Überschrift
            $listed = fn (array $line): bool => count($leaders) >= 3 && (preg_match(self::LABEL, $line['text']) === 1 || preg_match('/^(?:Inhalt(?:sverzeichnis)?|Seiten?)$/iu', $line['text']) === 1
                || array_any($leaders, fn (array $l): bool => min($l['bottom'], $line['bottom']) - max($l['top'], $line['top']) > 0.5 * min($l['height'], $line['height'])));
            $out[] = array_values(array_filter($page, function (array $line, int $i) use ($edge, $count, $shape, $limit, $p, $title, $listed): bool {
                if ($title !== null && isset($edge[$p][$i]) && preg_match(self::FRAME, $line['text']) === 1) {
                    return false;
                }
                $margin = isset($edge[$p][$i]) && ! ($title !== null && $p === 0 && $line['height'] > $title) && preg_match(self::ARTICLE, $line['text']) !== 1
                    && ($count[$shape($line['text'])] >= $limit || preg_match('/^(?:Seite\s*)?[-–]?\s*\d{1,3}\s*[-–]?(?:\s*(?:\/|von)\s*\d{1,3})?$/ui', $line['text']) === 1);

                return ! $margin && preg_match(self::LEADER, $line['text']) !== 1 && ! $listed($line);
            }, ARRAY_FILTER_USE_BOTH));
        }

        return $out;
    }

    /**
     * Alle Zeilen mit dem Hinweis, ob davor ein grösserer Abstand liegt; null am Seitenanfang, wo der Satz weiterlaufen kann.
     *
     * @param  list<list<Zeile>>  $pages
     * @return list<array{text: string, height: float, gap: bool|null, tight: bool}>
     */
    private static function spaced(array $pages, float $body): array
    {
        $steps = [];
        $kept = [];
        $floor = max([0.0, ...array_column(array_merge(...$pages), 'bottom')]);
        $full = true;   // endet die Seite davor weit oben, beginnt auf der nächsten etwas Neues
        foreach ($pages as $page) {
            foreach ($page as $i => $line) {
                $step = $i === 0 ? null : ($line['bottom'] - $page[$i - 1]['bottom']) / $body;
                if ($step !== null && $step > 0.5 && $step < 3) {
                    $steps[] = $step;
                }
                $kept[] = ['text' => $line['text'], 'height' => $line['height'], 'step' => $step ?? ($full ? null : INF)];
            }
            $full = $page === [] || max(array_column($page, 'bottom')) > 0.6 * $floor;
        }
        sort($steps);
        $usual = $steps[intdiv(count($steps), 3)] ?? 1.2;   // unteres Drittel: Zeilen im selben Absatz

        return array_map(fn (array $l): array => ['text' => $l['text'], 'height' => $l['height'], 'gap' => $l['step'] === null ? null : $l['step'] > 1.3 * $usual || $l['step'] < 0,
            'tight' => $l['step'] !== null && $l['step'] > 0 && 1.35 * $l['height'] > $l['step'] * $body], $kept);
    }

    /** Artikel zuoberst auf der Seite, auch wenn der Text davor ohne Satzzeichen endet; nicht nach «gemäss», «und» … */
    private static function opensPage(string $rest, string $before): bool
    {
        return self::isTitle(trim($rest)) && preg_match('/(?:^|\s)(?:gemäss|nach|und|oder|sowie|von|vom|in|im|mit|zu|bis|laut|aus|auf|durch|an|siehe|vgl\.|Art\.|[,;(–-])$/u', self::withoutMark($before)) !== 1;
    }

    /** «Art. 5 Abs. 2 …» mitten im Satz ist ein Verweis, keine Überschrift. */
    private static function startsArticle(string $rest): bool
    {
        return preg_match('/^(Abs\b|Absatz\b|lit\b|Ziff|ff?\b|und\b|oder\b|bis\b|[,;)–-]|(?:der|des|dieses|dieser|GG|VSG|VSV|LPG|LPVO|GPR|KV|BV|PG|PBG|OR|ZGB)\b)/u', trim($rest)) !== 1;
    }

    private static function isTitle(string $line): bool
    {
        return mb_strlen($line) <= 90 && preg_match('/^\p{Lu}/u', $line) === 1 && preg_match('/[.;:,]$/u', $line) !== 1;
    }

    /** «I. Allgemeines», «A. Organisation», «2.1 Zweck» oder eine kurze Zeile in Grossbuchstaben */
    private static function isHeading(string $line): bool
    {
        if (mb_strlen($line) > 100 || preg_match('/[;:,]$/u', $line) === 1) {
            return false;
        }

        return preg_match('/^(?:[IVX]{1,5}|[A-Z])\.\s+\p{Lu}/u', $line) === 1
            || preg_match('/^\d{1,2}(?:\.\d{1,2}){0,3}\.?\s+\p{Lu}[^.!?]*\??$/u', $line) === 1 && preg_match('/^\d{1,2}(?:\.\d|\.\s)/', $line) === 1
            || preg_match('/^(?:Anhang|Kapitel|Teil)\s+(?:\d+|[A-ZIVX]+)(?:\s*[:.–-]?\s*\p{Lu}[^.]{0,70})?$/u', $line) === 1
            || preg_match('/^[\p{Lu}\s\d().,&«»-]{5,}$/u', $line) === 1 && preg_match('/\p{Lu}{4,}/u', $line) === 1
            || preg_match('/^(?:Reglement|Verordnung|Gemeindeordnung|Geschäftsordnung|Statuten|Schulordnung|Gebührentarif|Konzept|Leitbild|Weisung|Richtlinie)\p{L}*(?:\s+[^.;:]*)?$/u', $line) === 1 && mb_strlen($line) <= 80;
    }

    public static function join(string $text, string $line): string
    {
        if ($text === '') {
            return $line;
        }
        if (preg_match('/\p{L}[-\x{2010}\x{2011}]$/u', self::tail($text)) === 1) {
            if (preg_match(self::JOINERS, $line) === 1) {
                return "{$text} {$line}";
            }

            return preg_match('/^\p{Ll}/u', $line) === 1 ? mb_substr($text, 0, -1).$line : $text.$line;
        }

        return "{$text} {$line}";
    }

    /** Ende des Textes ohne Fussnotenzeichen: «… anwendbar.[^19]» ist ein abgeschlossener Satz. */
    private static function withoutMark(string $text): string
    {
        return self::tail((string) preg_replace('/(?:,?\[\^\d+\])+$/', '', mb_strcut($text, max(0, strlen($text) - 60))));
    }

    /** Letzte Zeichen; der ganze Absatz müsste sonst für jede Zeile neu gelesen werden. */
    private static function tail(string $text): string
    {
        return mb_strcut($text, max(0, strlen($text) - 12));
    }
}
