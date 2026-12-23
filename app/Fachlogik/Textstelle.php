<?php

namespace App\Fachlogik;

/** Stellen (Paragraf, Artikel, Ingress) und Verweise in der Textfassung eines Erlasses (Markdown). */
final class Textstelle
{
    /** Text einer Stelle: «§ 28.», «Art. 62», «Ingress» oder «suche:<Anfang des Absatzes>». Leer, wenn nicht gefunden. */
    public static function text(string $markdown, string $location): string
    {
        if (str_starts_with($location, 'suche:')) {
            return preg_match('/^'.preg_quote(substr($location, 6), '/').'[^\n]*/mu', $markdown, $m) === 1 ? trim(self::withoutNotes($m[0])) : '';
        }
        if ($location === 'Ingress') {
            return preg_match('/^\(vom [^\n]*/mu', $markdown, $m) === 1 ? trim((string) preg_replace('/\) \d+,/u', ')', self::withoutNotes($m[0]))) : '';
        }
        if (preg_match('/^### '.preg_quote($location, '/').'(?!\d)[^\n]*\n\n(.*?)(?=\n### |\n## |\n---\n|\z)/msu', $markdown, $m) !== 1) {
            return '';
        }

        return trim(str_replace('### ', '', self::withoutNotes($m[0])));
    }

    /** Anzeige einer Stelle; «suche:» zeigt nur den Anfang bis zum ersten Absatzzeichen. */
    public static function label(string $location, string $act): string
    {
        return str_starts_with($location, 'suche:')
            ? explode(' ¹', substr($location, 6))[0].($act === '720.1' ? ' (Anhang IVöB)' : '')
            : $location;
    }

    public static function withoutNotes(string $text): string
    {
        return (string) preg_replace('/\[\^\w+\]/u', '', $text);
    }

    /**
     * Absätze ohne Fussnoten.
     *
     * @return list<string>
     */
    public static function paragraphs(string $markdown): array
    {
        $body = explode("\n\n---\n\n", $markdown, 2)[0];

        return array_values(array_filter(explode("\n\n", trim($body)), fn (string $b): bool => trim($b) !== ''));
    }

    /**
     * Stelle je Absatz («Ingress», «§ 12.», «Art. 3»).
     *
     * @param  list<string>  $paragraphs
     * @return list<string>
     */
    public static function locations(array $paragraphs): array
    {
        $current = 'Ingress';
        $out = [];
        foreach ($paragraphs as $paragraph) {
            if (preg_match('/^### (§ \d+(?: [a-z])?\.|Art\. \d+[a-z]*)/u', $paragraph, $m) === 1) {
                $current = $m[1];
            }
            $out[] = $current;
        }

        return $out;
    }

    /** @return array<string, list<string>> Fussnote → Fundstellen */
    public static function notes(string $markdown): array
    {
        preg_match_all('/^\[\^(\w+)\]: (.*)$/mu', $markdown, $found, PREG_SET_ORDER);
        $notes = [];
        foreach ($found as $note) {
            preg_match_all('/\b(LS|SR) (\d[\d.]*\d)/u', $note[2], $citations, PREG_SET_ORDER);
            $notes[$note[1]] = array_map(fn (array $c): string => "{$c[1]} {$c[2]}", $citations);
        }

        return $notes;
    }

    /**
     * Verweise auf andere Erlasse in den Fussnoten, häufigste zuerst.
     *
     * @return array<string, int>
     */
    public static function references(string $markdown, string $own): array
    {
        $notes = self::notes($markdown);
        preg_match_all('/\[\^(\w+)\]/u', explode("\n---\n\n[^", $markdown, 2)[0], $used);
        $count = [];
        foreach ($used[1] as $note) {
            foreach ($notes[$note] ?? [] as $citation) {
                $count[$citation] = ($count[$citation] ?? 0) + 1;
            }
        }
        unset($count[$own]);
        arsort($count);

        return $count;
    }

    /**
     * Grundlagen laut Ingress und Vollzugsbestimmung (§ 1 bzw. Art. 1).
     *
     * @return array<string, array{art: string, stelle: string, text: string}>
     */
    public static function bases(string $markdown, bool $federal): array
    {
        if ($markdown === '') {
            return [];
        }
        $body = explode("\n---\n\n[^", $markdown, 2)[0];
        $notes = self::notes($markdown);
        $out = [];
        $paragraphs = array_slice(array_values(array_filter(array_map(trim(...), explode("\n\n", $body)), fn (string $p): bool => $p !== '')), 0, 6);
        $preamble = array_find($paragraphs, fn (string $p): bool => ! str_starts_with($p, '#') && preg_match('/gestützt auf|beschliesst|verordnet|verfügt|erlässt|vereinbar/u', $p) === 1) ?? '';
        $collect = function (string $text, string $relation, string $location) use (&$out, $notes): void {
            preg_match_all('/\[\^(\w+)\]/u', $text, $used);
            foreach ($used[1] as $note) {
                foreach ($notes[$note] ?? [] as $citation) {
                    $out[$citation] ??= ['art' => $relation, 'stelle' => $location, 'text' => mb_substr(self::withoutNotes($text), 0, 400)];
                }
            }
        };
        if (str_contains($preamble, 'gestützt auf')) {
            $collect($preamble, 'Grundlage (Ingress)', 'Ingress');
        }
        if (preg_match('/^### (?:§|Art\.) 1(?!\d)[^\n]*\n\n(.*?)(?=\n### |\n## |\z)/msu', $body, $m) === 1 && preg_match('/Vollzug|Ausführung/u', $m[1]) === 1) {
            $first = $federal ? 'Art. 1' : '§ 1';
            $collect($m[1], "Vollzug ({$first})", $first);
        }

        return $out;
    }

    /** Anker einer Bestimmung in der Textansicht, z. B. «par-28a»; Gegenstück: anker() in resources/js/lib/textfassung.ts */
    public static function anchor(?string $location): ?string
    {
        return preg_match('/^(?:(§) (\d+)(?: ([a-z]+))?\.?|Art\. (\d+)([a-z]*))/u', (string) $location, $m) !== 1 ? null : ($m[1] === '§' ? 'par-'.$m[2].($m[3] ?? '') : 'art-'.$m[4].$m[5]);
    }

    /** Zeichen ohne Leerraum, Trennstriche und Fussnoten, sortiert: gleich bei reinen Umbrüchen der PDF-Umwandlung. */
    public static function signature(string $text): string
    {
        $chars = mb_str_split((string) preg_replace('/[\s\-–]|\[\^\w+\]/u', '', $text));
        sort($chars, SORT_STRING);

        return implode('', $chars);
    }
}
