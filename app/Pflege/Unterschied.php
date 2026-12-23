<?php

namespace App\Pflege;

/** Unterschiede zweier Stände eines Eintrags, lesbar für den Prüfbericht: Feld → alt und neu, Unterlisten je Element. */
final class Unterschied
{
    /** Woran Elemente einer Unterliste wiederzuerkennen sind */
    private const IDENTITY = ['nodes' => ['node_key'], 'edges' => ['from_node_key', 'to_node_key'], 'notes' => ['url', 'title']];

    /**
     * @param  array<string, mixed>  $old  beide vereinheitlicht mit Format::canonical()
     * @param  array<string, mixed>  $new
     * @return array<string, mixed>
     */
    public static function of(string $list, array $old, array $new): array
    {
        $out = [];
        foreach (Format::FIELDS[$list] as $field => $type) {
            $before = $old[$field] ?? null;
            $after = $new[$field] ?? null;
            if ($before === $after) {
                continue;
            }
            if (! isset(self::IDENTITY[$field])) {
                $out[$field] = ['old' => $before, 'new' => $after];

                continue;
            }
            $id = fn (array $item): string => implode(' → ', array_map(fn (string $f): string => (string) ($item[$f] ?? ''), self::IDENTITY[$field]));
            $before = array_combine(array_map($id, $before ?? []), $before ?? []);
            $after = array_combine(array_map($id, $after ?? []), $after ?? []);
            foreach (array_diff_key($after, $before) as $key => $item) {
                $out["{$field}: {$key}"] = ['old' => null, 'new' => $item];
            }
            foreach (array_diff_key($before, $after) as $key => $item) {
                $out["{$field}: {$key}"] = ['old' => $item, 'new' => null];
            }
            foreach (array_intersect_key($after, $before) as $key => $item) {
                foreach (self::of($type, $before[$key], $item) as $inner => $change) {
                    $out["{$field}: {$key} › {$inner}"] = $change;
                }
            }
            if ($out === [] || array_keys(array_intersect_key($before, $after)) !== array_keys(array_intersect_key($after, $before))) {
                $out["{$field}: Reihenfolge"] = ['old' => array_keys($before), 'new' => array_keys($after)];
            }
        }

        return $out;
    }
}
