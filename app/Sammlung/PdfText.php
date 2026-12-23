<?php

namespace App\Sammlung;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Text aus einem PDF als gegliedertes Markdown (#35, CX9). Läuft mit poppler auf dem eigenen Server, kein Dienst von
 * aussen. Das Ergebnis ist ein Vorschlag: Ein Mensch prüft und gibt ihn frei (CX11).
 *
 * @phpstan-type Zeile array{text: string, left: float, top: float, bottom: float, height: float}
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

    private const ARTICLE = '/^(?:(Art\.|Artikel|§)\s*(\d+)\s?([a-z](?:bis|ter|quater)?(?![\p{L}])|bis\b|ter\b|quater\b)?\.?)(?:\s+(.*))?$/u';

    public static function available(): bool
    {
        return (new ExecutableFinder)->find('pdftotext') !== null;
    }

    /** @return array{markdown: string, seiten: int, scan: bool}|null null = nicht lesbar */
    public static function extract(string $pdf): ?array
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
        $lines = 0;
        $buffer = '';
        try {
            // Seite um Seite lesen, damit nie die ganze Ausgabe im Speicher liegt
            $process->run(function (string $type, string $chunk) use (&$pages, &$lines, &$buffer, $process): void {
                if ($type !== Process::OUT || $lines > self::MAX_LINES) {
                    return;
                }
                $from = max(0, strlen($buffer) - 7);
                $buffer .= $chunk;
                while (($end = strpos($buffer, '</page>', $from)) !== false) {
                    $page = substr($buffer, 0, $end);
                    $pages[] = $found = self::page($page);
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

        return ['markdown' => self::markdown($pages), 'seiten' => $count, 'scan' => $chars < self::SCAN * $count];
    }

    /**
     * Zeilen einer Seite in Lesereihenfolge mit Lage und Schrifthöhe.
     *
     * @return list<Zeile>
     */
    private static function page(string $page): array
    {
        $lines = [];
        preg_match_all('~<line xMin="([\d.-]+)" yMin="([\d.-]+)" xMax="[\d.-]+" yMax="([\d.-]+)">(.*?)</line>~s', $page, $found, PREG_SET_ORDER);
        foreach ($found as [, $left, $top, $bottom, $inner]) {
            preg_match_all('~<word [^>]*yMin="([\d.-]+)"[^>]*yMax="([\d.-]+)"[^>]*>(.*?)</word>~s', $inner, $words, PREG_SET_ORDER);
            $words = array_map(fn (array $w): array => ['h' => (float) $w[2] - (float) $w[1], 't' => trim(str_replace(["\u{AD}", "\0"], '', html_entity_decode($w[3], ENT_QUOTES | ENT_XML1, 'UTF-8')))], $words);
            $words = array_values(array_filter($words, fn (array $w): bool => $w['t'] !== ''));
            if ($words === []) {
                continue;
            }
            $height = max(array_column($words, 'h'));
            // Hochgestellte Zahlen sind kleiner als der Text: am Anfang die Absatznummer, sonst eine Fussnote
            foreach ($words as $i => $word) {
                if (count($words) > 1 && $word['h'] < 0.85 * $height && preg_match('/^(\d{1,2})([.,;:]?)$/', $word['t'], $m) === 1) {
                    $words[$i]['t'] = $i === 0 ? strtr($m[1], self::RAISED) : "\u{1}[^{$m[1]}]{$m[2]}";
                }
            }
            $lines[] = ['text' => trim((string) preg_replace(['/\s*\x{1}/u', '/(?<=\])\s+(?=[.,;:])/u', '/\s+/u'], ['', '', ' '], implode(' ', array_column($words, 't')))), 'left' => (float) $left, 'top' => (float) $top, 'bottom' => (float) $bottom, 'height' => $height];
        }

        return self::withLabels($lines);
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
            if (preg_match('/^(?:'.self::BULLET.'|\d{1,2}[.)]?|[a-z]{1,2}[.)]|(?:Art\.|§)\s*\d+\s?[a-z]?\.?)$/u', $label['text']) !== 1) {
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
                $lines[$best] = [...$lines[$best], 'text' => ($raised ? strtr($label['text'], self::RAISED) : $label['text']).' '.$lines[$best]['text'], 'left' => $label['left']];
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

    /** @param  list<list<Zeile>>  $pages */
    private static function markdown(array $pages): string
    {
        $body = self::bodyHeight($pages);
        $notes = [];
        $pages = array_map(function (array $lines) use ($body, &$notes): array {
            return self::withoutNotes($lines, $body, $notes);
        }, self::withoutMargins($pages));
        $blocks = [];
        $text = '';
        $before = $body;
        $heading = 0.0;   // Schrifthöhe des Titels, der gerade über mehrere Zeilen läuft
        $untitled = false;   // Artikel ohne Titel auf derselben Zeile
        foreach (self::spaced($pages, $body) as ['text' => $line, 'height' => $height, 'gap' => $gap, 'tight' => $tight]) {
            $large = $height > 1.12 * $body;
            if ($heading > 0.0 && $tight && abs($heading - $height) < 0.3 && preg_match(self::ARTICLE, $line) !== 1) {
                $blocks[] = self::join((string) array_pop($blocks), $line);

                continue;
            }
            $heading = 0.0;
            $changed = abs($height - $before) > 1;
            $before = $height;
            $ended = $text === '' || $gap === true || ($large && $changed) || preg_match('/[.:;!?»)]$/u', self::tail($text)) === 1;
            if (preg_match(self::ARTICLE, $line, $m) === 1 && ($ended || $large) && self::startsArticle($m[4] ?? '')) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $suffix = $m[3] ?? '';
                $name = $m[1] === '§' ? "§ {$m[2]}".($suffix === '' ? '' : " {$suffix}").'.' : "Art. {$m[2]}{$suffix}";
                $rest = trim($m[4] ?? '');
                $title = self::isTitle($rest) ? $rest : '';
                $blocks[] = rtrim("### {$name} {$title}");
                $text = $title === '' ? $rest : '';
                $untitled = $rest === '';
                $heading = $large && $title !== '' ? $height : 0.0;

                continue;
            }
            if ($untitled) {
                $untitled = false;
                if (self::isTitle($line) && ! self::isHeading($line)) {
                    $blocks[] = array_pop($blocks)." {$line}";

                    continue;
                }
            }
            if (($large && mb_strlen($line) <= 120 && $ended) || (self::isHeading($line) && $ended)) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $blocks[] = ($blocks === [] ? '# ' : '## ').$line;
                $heading = $height;

                continue;
            }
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
            } elseif (preg_match('/^[⁰¹²³⁴⁵⁶⁷⁸⁹]+\s/u', $line) === 1) {
                $blocks = self::closed($blocks, $text);
                $text = '';
                $text = $line;
            } elseif (preg_match('/^(\d{1,2})\s?(?=\p{Lu})/u', $line, $m) === 1 && $ended) {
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
        $used = array_filter($notes, fn (int $n): bool => str_contains(implode($blocks), "[^{$n}]"), ARRAY_FILTER_USE_KEY);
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
     * @return list<list<Zeile>>
     */
    private static function withoutMargins(array $pages): array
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
            $out[] = array_values(array_filter($page, function (array $line, int $i) use ($edge, $count, $shape, $limit, $p): bool {
                $margin = isset($edge[$p][$i]) && preg_match(self::ARTICLE, $line['text']) !== 1
                    && ($count[$shape($line['text'])] >= $limit || preg_match('/^(?:Seite\s*)?[-–]?\s*\d{1,3}\s*[-–]?(?:\s*(?:\/|von)\s*\d{1,3})?$/ui', $line['text']) === 1);

                return ! $margin && preg_match('/\.{4,}\s*\d*$|(?:\s\.){4,}\s*\d*$/u', $line['text']) !== 1;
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
        foreach ($pages as $page) {
            foreach ($page as $i => $line) {
                $step = $i === 0 ? null : ($line['bottom'] - $page[$i - 1]['bottom']) / $body;
                if ($step !== null && $step > 0.5 && $step < 3) {
                    $steps[] = $step;
                }
                $kept[] = ['text' => $line['text'], 'height' => $line['height'], 'step' => $step];
            }
        }
        sort($steps);
        $usual = $steps[intdiv(count($steps), 3)] ?? 1.2;   // unteres Drittel: Zeilen im selben Absatz

        return array_map(fn (array $l): array => ['text' => $l['text'], 'height' => $l['height'], 'gap' => $l['step'] === null ? null : $l['step'] > 1.3 * $usual || $l['step'] < 0,
            'tight' => $l['step'] !== null && $l['step'] > 0 && 1.35 * $l['height'] > $l['step'] * $body], $kept);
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

    private static function join(string $text, string $line): string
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

    /** Letzte Zeichen; der ganze Absatz müsste sonst für jede Zeile neu gelesen werden. */
    private static function tail(string $text): string
    {
        return mb_strcut($text, max(0, strlen($text) - 12));
    }
}
