<?php

namespace App\Sammlung;

use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Texterkennung für gescannte PDF (#90, KONZEPT-CODEX §6.1): poppler zeichnet die Seiten, Tesseract liest sie. Beides läuft auf
 * dem eigenen Server, kein Dokument geht nach aussen. Das Ergebnis bleibt ein Vorschlag bis zur Freigabe (CX11).
 */
final class Texterkennung
{
    /** Längere Kante in Bildpunkten; A4 ergibt 300 dpi, übergrosse Seiten werden dadurch nicht zur Last */
    private const PIXELS = 3508;

    /** Dieselbe Kante in Punkten, der Masseinheit von poppler */
    private const POINTS = 842;

    private const MAX_PAGES = 200;

    private const PAGE_SECONDS = 60;

    private const PARALLEL = 3;

    private const MEMORY = 1024 * 1024 * 1024;

    /** Abweichung, bis zu der eine Zeile als gleich gross wie die Grundschrift gilt; Tesseract misst ungenau */
    private const TOLERANCE = 0.18;

    public static function available(): bool
    {
        $find = new ExecutableFinder;

        return config('codex.texterkennung') === 'tesseract' && $find->find('tesseract') !== null && $find->find('pdftoppm') !== null;
    }

    /**
     * Seiten in der Form von `pdftotext -bbox-layout`, damit Titel, Artikel und Absätze gleich erkannt werden wie bei anderen PDF.
     *
     * @param  int  $pages  Anzahl Seiten des PDF
     * @param  int  $seconds  so lange darf es insgesamt dauern
     * @return list<string>|null null = nicht verfügbar, zu lang oder gescheitert; nie nur ein Teil des Textes
     */
    public static function read(string $pdf, int $pages, int $seconds): ?array
    {
        if (! self::available() || $pages < 1 || $pages > self::MAX_PAGES) {
            return null;
        }
        $file = (string) tempnam(sys_get_temp_dir(), 'codex-scan');
        $until = microtime(true) + $seconds;
        /** @var array<int, Process> $running */
        $running = [];
        $found = [];
        try {
            file_put_contents($file, $pdf);
            for ($page = 1; $page <= $pages || $running !== []; $page++) {
                if ($page <= $pages) {
                    $image = self::process(['pdftoppm', '-f', (string) $page, '-l', (string) $page, '-scale-to', (string) self::PIXELS, '-gray', '-png', $file]);
                    if ($image->run() !== 0 || $image->getOutput() === '') {
                        return null;
                    }
                    $running[$page] = self::process(['tesseract', 'stdin', 'stdout', '-l', 'deu', '--psm', '1', 'hocr'], $image->getOutput());
                    $running[$page]->start();
                }
                while ($running !== [] && (count($running) >= self::PARALLEL || $page >= $pages)) {
                    foreach ($running as $number => $process) {
                        $process->checkTimeout();
                        if (! $process->isRunning()) {
                            if (! $process->isSuccessful()) {
                                return null;
                            }
                            $found[$number] = $process->getOutput();
                            unset($running[$number]);
                        }
                    }
                    if (microtime(true) > $until) {
                        return null;
                    }
                    usleep(20_000);
                }
            }
        } catch (RuntimeException) {
            return null;
        } finally {
            foreach ($running as $process) {
                $process->stop(0);
            }
            @unlink($file);
        }
        ksort($found);

        return self::layout(array_values($found));
    }

    /**
     * hOCR von Tesseract in Zeilen und Wörter mit Lage in Punkten; alle Wörter einer Zeile erhalten deren Schriftgrösse.
     *
     * @param  list<string>  $pages
     * @return list<string>
     */
    public static function layout(array $pages): array
    {
        $lines = [];
        $sizes = [];
        foreach ($pages as $p => $html) {
            // Je Zeile beginnt ein neuer Abschnitt; ein Wort steht nie über die Grenze hinweg
            foreach (array_slice(preg_split('/<span class=[\'"](?=ocr_(?:line|header|caption|textfloat))/', $html) ?: [], 1) as $part) {
                if (preg_match('/title="bbox (\d+) (\d+) (\d+) (\d+)[^"]*?x_size ([\d.]+)/', $part, $line) !== 1) {
                    continue;
                }
                preg_match_all('~<span class=[\'"]ocrx_word[\'"][^>]*?title=[\'"]bbox (\d+) \d+ (\d+) \d+; x_wconf (\d+)[^>]*>(.*?)</span>~s', $part, $words, PREG_SET_ORDER);
                // Flecken und Linien liest Tesseract als unsichere Einzelzeichen
                $words = array_filter($words, fn (array $w): bool => (int) $w[3] >= 25 && trim(strip_tags($w[4])) !== '');
                if ($words === []) {
                    continue;
                }
                $size = (float) $line[5];
                $lines[$p][] = [(int) $line[2], (int) $line[4], $size, $words];
                array_push($sizes, ...array_fill(0, count($words), $size));
            }
        }
        sort($sizes);
        $body = $sizes[intdiv(count($sizes), 2)] ?? 1.0;
        $scale = self::POINTS / self::PIXELS;

        return array_map(function (int $p) use ($lines, $body, $scale): string {
            $out = '';
            foreach ($lines[$p] ?? [] as [$top, $bottom, $size, $words]) {
                $size = abs($size - $body) <= self::TOLERANCE * $body ? $body : $size;
                $from = ($top + $bottom - $size) / 2 * $scale;
                $out .= '<line x="">'.implode('', array_map(fn (array $w): string => sprintf('<word xMin="%.2F" yMin="%.2F" xMax="%.2F" yMax="%.2F">%s</word>', (int) $w[1] * $scale, $from, (int) $w[2] * $scale, $from + $size * $scale, strip_tags($w[4])), $words)).'</line>';
            }

            return $out;
        }, array_keys($pages));
    }

    /** @param  list<string>  $command */
    private static function process(array $command, ?string $input = null): Process
    {
        $limit = (new ExecutableFinder)->find('prlimit');

        return new Process([...($limit === null ? [] : [$limit, '--as='.self::MEMORY]), ...$command], env: ['OMP_THREAD_LIMIT' => '1'], input: $input, timeout: self::PAGE_SECONDS);
    }
}
