<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Datenmodell aus der laufenden Datenbank: Tabellen, Spalten, Beschreibungen und Verweise für die Seite «Entwickler». */
final class Datenmodell
{
    /** @return list<array{name: string, text: string, ansicht: bool, spalten: list<array{name: string, typ: string, pflicht: bool, text: string, verweis: string|null, schluessel: bool}>}> */
    public static function tables(): array
    {
        return Cache::remember('datenmodell:'.config('codex.version').':'.config('codex.build'), now()->addDay(), self::read(...));
    }

    /** @return list<array{name: string, text: string, ansicht: bool, spalten: list<array{name: string, typ: string, pflicht: bool, text: string, verweis: string|null, schluessel: bool}>}> */
    private static function read(): array
    {
        // Nur die fachlichen Tabellen aus codex.sql, nicht Konten, Sitzungen und Protokolle
        preg_match_all('/^CREATE (?:TABLE|(?:OR REPLACE )?VIEW) (\w+)/m', (string) file_get_contents(database_path('schema/codex.sql')), $found);
        $references = [];
        foreach (DB::select(<<<'SQL'
            SELECT c.conrelid AS relation, a.attname AS spalte, t.relname AS ziel
            FROM pg_constraint c
            JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = c.conkey[1]
            JOIN pg_class t ON t.oid = c.confrelid
            WHERE c.contype = 'f' AND c.connamespace = current_schema()::regnamespace AND cardinality(c.conkey) = 1
            SQL) as $row) {
            $references["{$row->relation}.{$row->spalte}"] = $row->ziel;
        }
        $tables = [];
        foreach (DB::select(<<<'SQL'
            SELECT r.oid AS relation, r.relname AS tabelle, r.relkind IN ('v', 'm') AS ansicht, coalesce(obj_description(r.oid, 'pg_class'), '') AS tabelle_text,
                a.attname AS spalte, format_type(a.atttypid, a.atttypmod) AS typ, a.attnotnull AS pflicht, coalesce(col_description(r.oid, a.attnum), '') AS text,
                EXISTS (SELECT 1 FROM pg_index i WHERE i.indrelid = r.oid AND i.indisprimary AND a.attnum = ANY (i.indkey)) AS schluessel
            FROM pg_class r
            JOIN pg_attribute a ON a.attrelid = r.oid AND a.attnum > 0 AND NOT a.attisdropped
            WHERE r.relnamespace = current_schema()::regnamespace AND r.relkind IN ('r', 'v', 'm')
            ORDER BY r.relname, a.attnum
            SQL) as $row) {
            if (! in_array($row->tabelle, $found[1], true)) {
                continue;
            }
            $tables[$row->tabelle] ??= ['name' => $row->tabelle, 'text' => $row->tabelle_text, 'ansicht' => (bool) $row->ansicht, 'spalten' => []];
            $tables[$row->tabelle]['spalten'][] = [
                'name' => $row->spalte, 'typ' => $row->typ, 'pflicht' => (bool) $row->pflicht, 'text' => $row->text,
                'verweis' => $references["{$row->relation}.{$row->spalte}"] ?? null, 'schluessel' => (bool) $row->schluessel,
            ];
        }

        return array_values($tables);
    }
}
