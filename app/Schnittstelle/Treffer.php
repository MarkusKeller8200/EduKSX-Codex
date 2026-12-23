<?php

namespace App\Schnittstelle;

use App\Fachlogik\Textstelle;
use stdClass;

/** Treffer der Suche und aufgelöste Fundstellen, gleich für API, MCP und die Seite «Suche». */
final class Treffer
{
    /**
     * @param  non-empty-list<string>  $words
     * @return array{legal_act_id: string, title: string, publisher_name: string, version_label: string|null, location: string|null, excerpt: string, type: string, url: string|null}
     */
    public static function hit(stdClass $row, array $words): array
    {
        $location = null;
        $excerpt = '';
        $paragraphs = $row->text_markdown === null ? [] : Textstelle::paragraphs($row->text_markdown);
        $best = self::best($paragraphs, $words);
        if ($best !== null) {
            $location = Textstelle::locations($paragraphs)[$best] ?? null;
            $text = (string) preg_replace('/^#+ /', '', Textstelle::withoutNotes($paragraphs[$best]));
            $at = min(array_filter(array_map(fn (string $w): int|false => mb_stripos($text, $w), $words), is_int(...)) ?: [0]);
            $excerpt = trim(mb_substr($text, max(0, $at - 80), 240));
        }

        return [
            'legal_act_id' => $row->id, 'title' => $row->title, 'publisher_name' => $row->publisher, 'version_label' => $row->label, 'location' => $location, 'excerpt' => $excerpt,
            'type' => $row->citation === null ? 'document' : 'legal_act', 'url' => self::page($row->act_key, $row, $location),
        ];
    }

    /** @return array{0: string, 1: string|null}|null Erlass und Bestimmung aus einer Fundstelle wie «LS 412.100 § 28» */
    public static function parse(string $citation): ?array
    {
        return preg_match('/^((?:LS|SR|GS)\s[\d.a-z]*\d)\s*,?\s*((?:§§?|Art\.?)\s*\d+\s*[a-z]?)?/ui', trim((string) preg_replace('/\s+/u', ' ', $citation)), $m) === 1 ? [$m[1], $m[2] ?? null] : null;
    }

    /**
     * Fundstelle dem Erlass und der Fassung am Stichtag zuordnen.
     *
     * @param  array{0: string, 1: string|null}  $citation
     * @return array<string, mixed>|null null = Erlass oder Bestimmung unbekannt
     */
    public static function citation(array $citation, string $validOn): ?array
    {
        $act = Ressourcen::query('legal-acts')->join('publishers as p', 'p.id', '=', 'publisher_id')->whereRaw('lower(citation) = ?', [mb_strtolower($citation[0])])->first(['legal_acts.*', 'p.name as publisher']);
        if ($act === null) {
            return null;
        }
        $version = Ressourcen::versions($validOn)->where('legal_act_id', $act->id)->first();
        $location = null;
        $text = '';
        if ($citation[1] !== null && $version?->text_markdown !== null) {
            $number = trim((string) preg_replace('/^(§§?|Art\.?)\s*/ui', '', $citation[1]));
            $location = array_find(["§ {$number}.", "Art. {$number}"], fn (string $candidate): bool => Textstelle::text($version->text_markdown, $candidate) !== '');
            if ($location === null) {
                return null;
            }
            $text = Textstelle::text($version->text_markdown, $location);
        }

        return [
            'legal_act_id' => $act->id, 'title' => $act->title, 'publisher_name' => $act->publisher, 'version_label' => $version?->label, 'location' => $location, 'excerpt' => $text,
            'type' => 'legal_act', 'url' => self::page($act->act_key, $version, $location),
        ];
    }

    /**
     * Absatz mit den meisten gesuchten Wörtern, der erste gewinnt.
     *
     * @param  list<string>  $paragraphs
     * @param  non-empty-list<string>  $words
     */
    private static function best(array $paragraphs, array $words): ?int
    {
        $best = null;
        $most = 0;
        foreach ($paragraphs as $i => $paragraph) {
            $count = count(array_filter($words, fn (string $w): bool => mb_stripos($paragraph, $w) !== false));
            if ($count > $most) {
                [$best, $most] = [$i, $count];
            }
            if ($most === count($words)) {
                break;
            }
        }

        return $best;
    }

    /** Seite mit dem Text, möglichst gleich bei der Stelle; sonst das Original. */
    private static function page(?string $key, ?stdClass $version, ?string $location): ?string
    {
        $anchor = Textstelle::anchor($location);
        $anchor = $anchor === null ? '' : "#{$anchor}";
        if ($version?->paragraph_count === null && $version?->text_markdown !== null) {
            return route('dokument', ['dokument' => $key]).$anchor;
        }

        return $version?->paragraph_count === null ? ($version->file_url ?? $version->source_url ?? null) : route('text', ['ls' => $key, 'nachtrag' => $version->supplement_number]).$anchor;
    }
}
