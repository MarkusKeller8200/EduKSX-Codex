<?php

namespace App\Fachlogik;

/**
 * Unterschiede zwischen zwei Textfassungen, Absatz für Absatz und wortgenau. Gleiches Format wie im Bestand:
 * `+` neuer Absatz (i), `-` gestrichener Absatz (vor, text), `~` geänderter Absatz (i, teile).
 */
final class Textvergleich
{
    /** Ab dieser Ähnlichkeit gilt ein Absatz als geändert, darunter als ersetzt. */
    private const SIMILAR = 0.35;

    /** @return array{aenderungen: list<array<string, mixed>>, zusammenfassung: array{neu: int, gestrichen: int, geaendert: int}} */
    public static function compare(string $old, string $new): array
    {
        $a = Textstelle::paragraphs($old);
        $b = Textstelle::paragraphs($new);
        $plain = fn (string $t): string => (string) preg_replace('/\[\^\d+[a-z]?\]/u', '', $t);
        $changes = [];
        foreach (self::opcodes(array_map($plain, $a), array_map($plain, $b)) as [$op, $i1, $i2, $j1, $j2]) {
            if ($op === 'equal') {
                continue;
            }
            $pairs = min($i2 - $i1, $j2 - $j1);
            for ($k = 0; $k < $pairs; $k++) {
                $parts = self::words($plain($a[$i1 + $k]), $plain($b[$j1 + $k]));
                if ($parts === null) {
                    $changes[] = ['i' => $j1 + $k, 'op' => '+'];
                    $changes[] = ['vor' => $j1 + $k, 'op' => '-', 'text' => $a[$i1 + $k]];
                } else {
                    $changes[] = ['i' => $j1 + $k, 'op' => '~', 'teile' => $parts];
                }
            }
            for ($k = $i1 + $pairs; $k < $i2; $k++) {
                $changes[] = ['vor' => $j2, 'op' => '-', 'text' => $a[$k]];
            }
            for ($k = $j1 + $pairs; $k < $j2; $k++) {
                $changes[] = ['i' => $k, 'op' => '+'];
            }
        }
        $count = array_count_values(array_column($changes, 'op')) + ['+' => 0, '-' => 0, '~' => 0];

        return ['aenderungen' => $changes, 'zusammenfassung' => ['neu' => $count['+'], 'gestrichen' => $count['-'], 'geaendert' => $count['~']]];
    }

    /** @return list<array{string, string}>|null null = zu verschieden */
    private static function words(string $old, string $new): ?array
    {
        $a = explode(' ', $old);
        $b = explode(' ', $new);
        $parts = [];
        $same = 0;
        foreach (self::opcodes($a, $b) as [$op, $i1, $i2, $j1, $j2]) {
            if ($op === 'equal') {
                $same += $i2 - $i1;
                $parts[] = ['=', implode(' ', array_slice($b, $j1, $j2 - $j1))];

                continue;
            }
            if ($i2 > $i1) {
                $parts[] = ['-', implode(' ', array_slice($a, $i1, $i2 - $i1))];
            }
            if ($j2 > $j1) {
                $parts[] = ['+', implode(' ', array_slice($b, $j1, $j2 - $j1))];
            }
        }

        return 2 * $same / (count($a) + count($b)) < self::SIMILAR ? null : $parts;
    }

    /**
     * Abschnitte equal, replace, delete, insert aus der längsten gemeinsamen Teilfolge (Myers).
     *
     * @param  list<string>  $a
     * @param  list<string>  $b
     * @return list<array{string, int, int, int, int}>
     */
    private static function opcodes(array $a, array $b): array
    {
        $matches = self::matches($a, $b);
        $matches[] = [count($a), count($b)];
        $out = [];
        [$i, $j] = [0, 0];
        foreach ($matches as [$x, $y]) {
            if ($i < $x || $j < $y) {
                $out[] = [$i < $x && $j < $y ? 'replace' : ($i < $x ? 'delete' : 'insert'), $i, $x, $j, $y];
            }
            if ($x < count($a)) {
                $last = array_key_last($out);
                if ($last !== null && $out[$last][0] === 'equal') {
                    $out[$last][2]++;
                    $out[$last][4]++;
                } else {
                    $out[] = ['equal', $x, $x + 1, $y, $y + 1];
                }
            }
            [$i, $j] = [$x + 1, $y + 1];
        }

        return $out;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     * @return list<array{int, int}>
     */
    private static function matches(array $a, array $b): array
    {
        [$n, $m] = [count($a), count($b)];
        $start = 0;
        while ($start < $n && $start < $m && $a[$start] === $b[$start]) {
            $start++;
        }
        [$endA, $endB] = [$n, $m];
        while ($endA > $start && $endB > $start && $a[$endA - 1] === $b[$endB - 1]) {
            $endA--;
            $endB--;
        }
        $out = [];
        for ($i = 0; $i < $start; $i++) {
            $out[] = [$i, $i];
        }
        [$rows, $columns] = [$endA - $start, $endB - $start];
        if ($rows > 0 && $columns > 0) {
            $v = [1 => 0];
            $trace = [];
            $max = $rows + $columns;
            for ($d = 0; $d <= $max; $d++) {
                $trace[] = $v;
                for ($k = -$d; $k <= $d; $k += 2) {
                    $x = $k === -$d || ($k !== $d && ($v[$k - 1] ?? -1) < ($v[$k + 1] ?? -1)) ? ($v[$k + 1] ?? 0) : ($v[$k - 1] ?? 0) + 1;
                    $y = $x - $k;
                    while ($x < $rows && $y < $columns && $a[$start + $x] === $b[$start + $y]) {
                        $x++;
                        $y++;
                    }
                    $v[$k] = $x;
                    if ($x >= $rows && $y >= $columns) {
                        break 2;
                    }
                }
            }
            $middle = [];
            [$x, $y] = [$rows, $columns];
            for ($d = count($trace) - 1; $d >= 0 && ($x > 0 || $y > 0); $d--) {
                $v = $trace[$d];
                $k = $x - $y;
                $before = $k === -$d || ($k !== $d && ($v[$k - 1] ?? -1) < ($v[$k + 1] ?? -1)) ? $k + 1 : $k - 1;
                $fromX = $v[$before] ?? 0;
                $fromY = $fromX - $before;
                while ($x > max(0, $fromX) && $y > max(0, $fromY)) {
                    $x--;
                    $y--;
                    $middle[] = [$start + $x, $start + $y];
                }
                [$x, $y] = [$fromX, $fromY];
            }
            $out = [...$out, ...array_reverse($middle)];
        }
        for ($i = 0; $i < $n - $endA; $i++) {
            $out[] = [$endA + $i, $endB + $i];
        }

        return $out;
    }
}
