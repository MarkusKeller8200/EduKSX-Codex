<?php

namespace App\Sammlung;

/**
 * Tabellen und Begriffslisten in zwei Spalten (#81): Zeilen, die nebeneinander stehen, gehören zusammen. Im Zweifel bleibt der Text,
 * wie er ist; Spaltensatz, Paragrafen und Verzeichnisse sind keine Tabellen.
 *
 * @phpstan-import-type Zeile from PdfText
 *
 * @phpstan-type Reihe array{top: float, bottom: float, cells: array<int, list<Zeile>>}
 */
final class PdfTabelle
{
    /** Zeichen vor jeder Zeile einer erkannten Tabelle bzw. Liste, bis der Text zusammengesetzt ist */
    public const MARK = "\u{4}";

    /** Mehr Zeilen hat keine echte Seite; das Vergleichen würde sonst zur Last */
    private const MAX_LINES = 500;

    /** So viele Zeilen mit mindestens zwei Zellen braucht es */
    private const ROWS = 3;

    /** Abweichung in Punkten, bis zu der zwei Zellen in derselben Spalte beginnen */
    private const EDGE = 3.0;

    /** Zeilen, die nie in einer Tabelle stehen: Paragrafen, Absatznummern, Punkte eines Verzeichnisses */
    private const TEXT = '/^(?:Art\.|Artikel|§)\s*\d|^[⁰¹²³⁴⁵⁶⁷⁸⁹]+\s|\.{4,}/u';

    private const BULLET = '/^(?:[•▪■●○→–—-]|\x{2212}|[\x{E000}-\x{F8FF}])(?:\s|$)/u';

    /** Länger ist kein Begriff mehr */
    private const TERM = 80;

    /**
     * @param  list<Zeile>  $lines
     * @param  list<Zeile>  $parts  dieselben Zeilen, an grossen Lücken getrennt
     * @return list<Zeile> jede Tabelle als eine Zeile an ihrer Stelle
     */
    public static function merge(array $lines, array $parts): array
    {
        if (count($parts) < 2 * self::ROWS || count($lines) > self::MAX_LINES) {
            return $lines;
        }
        $heights = array_column($lines, 'height');
        sort($heights);
        $height = $heights[intdiv(count($heights), 2)];
        [$cells, $origin] = self::cells($lines, $parts, $height);
        $bands = self::bands($cells);
        for ($from = 0; $from < count($bands); $from++) {
            if (count($bands[$from]) < 2) {
                continue;
            }
            [$rows, $used] = self::region(self::together($bands[$from], array_slice($bands, $from + 1), $height), $height);
            if ($rows !== null) {
                $keys = array_values(array_unique(array_merge(...array_map(fn (array $band): array => array_values(array_intersect_key($origin, $band)), array_slice($bands, $from, $used)))));
                sort($keys);
                $all = array_intersect_key($lines, array_flip($keys));
                $table = ['text' => self::text($rows), 'left' => min([INF, ...array_column($all, 'left')]), 'right' => max([0.0, ...array_column($all, 'right')]),
                    'top' => $rows[0]['top'], 'bottom' => $rows[count($rows) - 1]['bottom'], 'height' => $height];
                foreach ($keys as $n => $key) {
                    if ($n === 0) {
                        $lines[$key] = $table;
                    } else {
                        unset($lines[$key]);
                    }
                }
            }
            $from += max(0, $used - 1);
        }

        return array_values($lines);
    }

    /**
     * Zellen aller Zeilen und dazu die Zeile, aus der sie stammen.
     *
     * @param  list<Zeile>  $lines
     * @param  list<Zeile>  $parts
     * @return array{list<Zeile>, list<int>}
     */
    private static function cells(array $lines, array $parts, float $height): array
    {
        $cells = [];
        $origin = [];
        foreach ($lines as $i => $line) {
            if ($line['height'] <= 0.8 * $height) {
                continue;
            }
            $inside = array_values(array_filter($parts, fn (array $p): bool => $p['left'] >= $line['left'] && $p['right'] <= $line['right'] && $p['top'] >= $line['top'] && $p['bottom'] <= $line['bottom']));
            $rest = array_slice($inside, 1);
            $tail = implode(' ', array_column($rest, 'text'));
            if ($rest !== [] && str_ends_with($line['text'], " {$tail}")) {
                // Der Anfang trägt vielleicht schon eine Nummer, die links daneben stand
                $cells[] = [...$inside[0], 'left' => $line['left'], 'text' => rtrim(substr($line['text'], 0, -strlen($tail)))];
                array_push($cells, ...$rest);
            } else {
                $cells[] = $line;
            }
            array_push($origin, ...array_fill(0, count($cells) - count($origin), $i));
        }

        return [$cells, $origin];
    }

    /**
     * Was auf derselben Höhe steht, von oben nach unten und von links nach rechts.
     *
     * @param  array<int, Zeile>  $lines
     * @return list<non-empty-array<int, Zeile>>
     */
    private static function bands(array $lines): array
    {
        uasort($lines, fn (array $a, array $b): int => $a['top'] <=> $b['top']);
        $bands = [];
        foreach ($lines as $i => $line) {
            $last = array_key_last($bands);
            $first = $last === null ? null : $bands[$last][array_key_first($bands[$last])];
            if ($first !== null && min($first['bottom'], $line['bottom']) - max($first['top'], $line['top']) > 0.5 * min($first['height'], $line['height'])) {
                $bands[$last][$i] = $line;
            } else {
                $bands[] = [$i => $line];
            }
        }
        foreach ($bands as &$band) {
            uasort($band, fn (array $a, array $b): int => $a['left'] <=> $b['left']);
        }

        return $bands;
    }

    /**
     * Die Zeilen bis zum nächsten Absatz, der über die erste Spalte hinausläuft, oder bis zu einem grossen Abstand.
     *
     * @param  non-empty-array<int, Zeile>  $head
     * @param  list<non-empty-array<int, Zeile>>  $below
     * @return non-empty-list<non-empty-array<int, Zeile>>
     */
    private static function together(array $head, array $below, float $height): array
    {
        $second = array_values($head)[1]['left'] ?? INF;
        $out = [$head];
        $bottom = self::edges($head)[1];
        foreach ($below as $band) {
            $line = $band[array_key_first($band)];
            $wide = count($band) === 1 && $line['left'] < $second - self::EDGE && $line['right'] > $second - 2;
            [$top, $end] = self::edges($band);
            $gap = $top - $bottom;
            $bottom = $end;
            if ($wide || $gap > 1.5 * $height || array_any($band, fn (array $l): bool => preg_match(self::TEXT, $l['text']) === 1)) {
                break;
            }
            $out[] = $band;
        }

        return $out;
    }

    /**
     * @param  non-empty-array<int, Zeile>  $band
     * @return array{float, float} oben und unten
     */
    private static function edges(array $band): array
    {
        return [min(array_map(fn (array $l): float => $l['top'], $band)), max(array_map(fn (array $l): float => $l['bottom'], $band))];
    }

    /**
     * Tabelle, die mit der ersten Zeile beginnt.
     *
     * @param  list<non-empty-array<int, Zeile>>  $bands
     * @return array{non-empty-list<Reihe>|null, int} Reihen, null = keine Tabelle; dazu die Anzahl beurteilter Zeilen
     */
    private static function region(array $bands, float $height): array
    {
        $starts = self::starts($bands, $height);
        if (count($starts) < 2) {
            return [null, 0];
        }
        $placed = [];
        $clear = true;
        foreach ($bands as $n => $band) {
            $cells = [];
            foreach ($band as $line) {
                $column = array_find_key($starts, fn (float $x): bool => abs($x - $line['left']) <= self::EDGE);
                $beyond = $column !== null && isset($starts[$column + 1]) && $line['right'] > $starts[$column + 1] - 2;
                if ($column === null || isset($cells[$column]) || $beyond || preg_match(self::TEXT, $line['text']) === 1) {
                    break 2;
                }
                $cells[$column] = $line;
            }
            // Aufzählungen in den Zellen oder versetzte Zeilen: Die Reihen lassen sich nicht sicher bestimmen
            $tops = array_column($band, 'top');
            $clear = $clear && max($tops) - min($tops) < 0.25 * $height && ! array_any($band, fn (array $l): bool => preg_match(self::BULLET, $l['text']) === 1);
            [$top, $bottom] = self::edges($band);
            $gap = $n === 0 ? 0.0 : $top - self::edges($bands[$n - 1])[1];
            // Nach einem grösseren Abstand gehört eine einzelne Zeile nicht mehr dazu
            if ($gap > 2.5 * $height || count($cells) === 1 && $gap > 0.6 * $height) {
                break;
            }
            $placed[] = ['cells' => $cells, 'gap' => $gap, 'top' => $top, 'bottom' => $bottom];
        }
        // Fliesstext darunter beginnt oft am selben Rand wie die erste Spalte
        while ($placed !== [] && array_keys($placed[count($placed) - 1]['cells']) === [0] && $placed[count($placed) - 1]['gap'] > 0.35 * $height) {
            array_pop($placed);
        }
        $paired = array_filter($placed, fn (array $p): bool => count($p['cells']) > 1);
        if (! $clear || count($paired) < self::ROWS || self::flowing($placed, $starts)) {
            return [null, count($placed)];
        }

        return [self::rows($placed, $height, count($starts)), count($placed)];
    }

    /**
     * Linke Ränder der Spalten: Stellen, an denen in mehreren Zeilen neben einer anderen Zelle etwas beginnt.
     *
     * @param  list<non-empty-array<int, Zeile>>  $bands
     * @return list<float>
     */
    private static function starts(array $bands, float $height): array
    {
        $left = $bands[0][array_key_first($bands[0])]['left'];
        $found = [];
        foreach ($bands as $band) {
            $before = null;
            foreach ($band as $line) {
                if ($before !== null && 0.4 * $height < $line['left'] - $before['right']) {
                    $at = array_find_key($found, fn (array $f): bool => abs($f[0] - $line['left']) <= self::EDGE);
                    if ($at === null) {
                        $found[] = [$line['left'], 1];
                    } else {
                        $found[$at][1]++;
                    }
                }
                $before = $line;
            }
        }
        $starts = [$left, ...array_column(array_filter($found, fn (array $f): bool => $f[1] >= self::ROWS && $f[0] > $left + self::EDGE), 0)];
        sort($starts);

        return $starts;
    }

    /**
     * Spaltensatz wie in einer Zeitung: In der ersten Spalte füllen fast alle Zeilen die ganze Breite.
     *
     * @param  list<array{cells: array<int, Zeile>, gap: float, top: float, bottom: float}>  $placed
     * @param  list<float>  $starts
     */
    private static function flowing(array $placed, array $starts): bool
    {
        $first = array_column(array_column($placed, 'cells'), 0);
        $width = max([1.0, ...array_map(fn (array $l): float => $l['right'] - $l['left'], $first)]);
        $full = array_filter($first, fn (array $l): bool => 0.85 * $width < $l['right'] - $l['left']);

        return $first === [] || $width > 0.7 * ($starts[1] - $starts[0]) && count($full) > 0.6 * count($first);
    }

    /**
     * Zeilen derselben Zelle zusammenfassen. Sind die Reihen durch Abstände getrennt, zählen diese; sonst beginnt eine Reihe, wo in
     * der ersten Spalte etwas steht.
     *
     * @param  list<array{cells: array<int, Zeile>, gap: float, top: float, bottom: float}>  $placed
     * @return non-empty-list<Reihe>|null null = Reihen nicht eindeutig
     */
    private static function rows(array $placed, float $height, int $columns): ?array
    {
        $gaps = array_map(fn (array $p): float => $p['gap'], array_slice($placed, 1));
        if ($gaps === []) {
            return null;
        }
        $wide = min($gaps) + 0.3 * $height;
        $separated = max($gaps) > $wide;
        // Zwischen den Zeilen einer Zelle ist der Abstand immer gleich, sonst sind die Spalten gegeneinander versetzt
        $uneven = array_any($gaps, fn (float $g): bool => $g <= $wide && $g > $wide - 0.15 * $height);
        if ($separated ? $uneven : $columns > 2 && array_any($placed, fn (array $p): bool => preg_match('/^\p{Ll}/u', $p['cells'][0]['text'] ?? '') === 1)) {
            return null;
        }
        $rows = [];
        $row = null;
        $term = '';   // was in der ersten Spalte zuletzt stand
        foreach ($placed as $line) {
            if ($row === null || ($separated ? $line['gap'] > $wide : isset($line['cells'][0]) && count($line['cells']) > 1 && ! str_ends_with($term, '-'))) {
                if ($row !== null) {
                    $rows[] = $row;
                }
                $row = ['top' => $line['top'], 'bottom' => $line['bottom'], 'cells' => []];
            }
            foreach ($line['cells'] as $column => $cell) {
                $row['cells'][$column][] = $cell;
            }
            $term = $line['cells'][0]['text'] ?? $term;
            $row['bottom'] = max($row['bottom'], $line['bottom']);
        }
        if ($row !== null) {
            $rows[] = $row;
        }

        return count($rows) < 2 ? null : $rows;
    }

    /**
     * Begriffsliste als Aufzählung «Begriff: Erklärung», alles andere als Tabelle wie bei den Texten von Fedlex.
     *
     * @param  non-empty-list<Reihe>  $rows
     */
    private static function text(array $rows): string
    {
        $columns = max(array_map(fn (array $r): int => max([0, ...array_keys($r['cells'])]), $rows)) + 1;
        $cells = array_map(fn (array $r): array => array_map(fn (int $c): string => array_reduce($r['cells'][$c] ?? [], fn (string $t, array $l): string => PdfText::join($t, str_replace("\u{3}", '', $l['text'])), ''), range(0, $columns - 1)), $rows);
        $long = array_filter($cells, fn (array $c): bool => mb_strlen($c[1] ?? '') > 60);
        if ($columns === 2 && count($long) * 2 >= count($cells) && array_all($cells, fn (array $c): bool => $c[0] !== '' && mb_strlen($c[0]) <= self::TERM)) {
            return implode('', array_map(fn (array $c): string => self::MARK.'- '.rtrim($c[0], ': ').': '.preg_replace('/^[–—:-]\s+/u', '', $c[1]), $cells));
        }

        return self::MARK.implode("\n", array_map(fn (array $c): string => '| '.implode(' | ', array_map(fn (string $t): string => str_replace('|', '/', $t), $c)).' |', $cells));
    }
}
