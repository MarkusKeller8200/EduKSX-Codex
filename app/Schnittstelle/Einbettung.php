<?php

namespace App\Schnittstelle;

use App\Support\Bereiche;
use Illuminate\Support\Facades\DB;

/** Rechtssammlung einer Organisation für den Baustein auf ihrer Website (CX3, CX4). */
final class Einbettung
{
    /** @return array<string, mixed>|null */
    public static function of(string $publisherKey): ?array
    {
        $publisher = array_find(Bereiche::get('organisationen'), fn (array $p): bool => $p['id'] === $publisherKey);
        if ($publisher === null) {
            return null;
        }

        return [
            'publisher_key' => $publisherKey,
            'name' => $publisher['name'],
            'as_of' => DB::table('publishers')->where('publisher_key', $publisherKey)->value('captured_on'),
            'appearance' => (object) array_filter($publisher['theme'] ?? [], is_string(...)),
            'css' => DB::table('publishers')->where('publisher_key', $publisherKey)->value('embed_css'),
            'sections' => self::sections($publisher['sections']),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private static function sections(array $sections): array
    {
        return array_map(fn (array $s): array => [
            'title' => $s['titel'],
            'children' => self::sections($s['kinder']),
            'documents' => array_map(fn (array $d): array => [
                'key' => (string) $d['vid'],
                'number' => isset($d['nummer']) ? (string) $d['nummer'] : null,
                'title' => $d['titel'],
                'valid_from' => self::date($d['gueltig_seit'] ?? null),
                'published_on' => self::date($d['veroeffentlicht'] ?? $d['datum'] ?? null),
                'version_label' => $d['versionen'][0]['stand'] ?? null,
                'file_size' => $d['groesse'] ?? null,
                'file_url' => $d['url'] ?? null,
                'preview_url' => ($d['url'] ?? null) === null ? null : route('vorschau', ['dokument' => $d['vid']]),
            ], $s['dokumente']),
        ], $sections);
    }

    private static function date(?string $shown): ?string
    {
        return $shown !== null && preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $shown, $m) === 1 ? sprintf('%s-%02d-%02d', $m[3], $m[2], $m[1]) : null;
    }
}
