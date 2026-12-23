<?php

namespace App\Ki;

use App\Fachlogik\Textstelle;
use App\Schnittstelle\Suche;
use App\Schnittstelle\Treffer;
use stdClass;

/**
 * Textstellen zu einer Frage: Codex sucht sie selbst in den publizierten Fassungen. Das Modell liefert nur Suchwörter und
 * Fundstellen und hat keine Werkzeuge (KW11 b).
 *
 * @phpstan-type Beleg array{nr: int, erlass: string, herausgeber: string, fassung: string|null, stelle: string|null, text: string, url: string|null}
 */
final class Belege
{
    private const MAX = 18;

    private const MAX_CHARS = 48_000;

    private const MAX_EACH = 4000;

    /** @var array<string, array{erlass: string, herausgeber: string, fassung: string|null, stelle: string|null, text: string, url: string|null}> */
    private array $found = [];

    /**
     * @param  list<string>  $citations
     * @param  list<string>  $terms
     * @return list<Beleg>
     */
    public static function collect(array $citations, array $terms, ?string $publisher, string $validOn): array
    {
        $self = new self;
        foreach ($citations as $citation) {
            $parsed = Treffer::parse($citation);
            $hit = $parsed === null || $parsed[1] === null ? null : Treffer::citation($parsed, $validOn);
            if ($hit !== null) {
                $self->add($hit['title'], $hit['publisher_name'], $hit['version_label'], $hit['location'], $hit['excerpt'], $hit['url']);
            }
        }
        // Reihum je Suche und Ebene eine Stelle, damit ein häufiges Wort die übrigen nicht verdrängt
        $queues = [];
        foreach ($terms as $term) {
            $words = Suche::words($term);
            foreach ([...($publisher === null ? [] : [['municipal', $publisher, 5]]), ['cantonal', null, 5], ['federal', null, 2]] as [$level, $only, $limit]) {
                $queues[] = array_merge(...array_map(fn (stdClass $row): array => self::places($row, $words), Suche::find($words, $validOn, $only, $level, $limit)->all()));
            }
        }
        while (($queues = array_filter($queues)) !== [] && count($self->found) < self::MAX) {
            foreach ($queues as &$queue) {
                $place = array_shift($queue);
                $self->add(...$place);
            }
            unset($queue);
        }
        $out = [];
        $chars = 0;
        foreach (array_slice(array_values($self->found), 0, self::MAX) as $passage) {
            $chars += mb_strlen($passage['text']);
            if ($chars > self::MAX_CHARS) {
                break;
            }
            $out[] = ['nr' => count($out) + 1, ...$passage];
        }

        return $out;
    }

    /**
     * Die drei Stellen eines Erlasses, in denen die Wörter am dichtesten stehen; ein Titel mit dem Wort zählt mehr.
     *
     * @param  non-empty-list<string>  $words
     * @return list<array{0: string, 1: string, 2: string|null, 3: string|null, 4: string, 5: string|null}>
     */
    private static function places(stdClass $row, array $words): array
    {
        if ($row->text_markdown === null) {
            return [];
        }
        $paragraphs = Textstelle::paragraphs($row->text_markdown);
        $locations = Textstelle::locations($paragraphs);
        $texts = [];
        $scores = [];
        foreach ($paragraphs as $i => $paragraph) {
            $at = $locations[$i];
            // ohne Gliederung in Paragrafen: Abschnitte von je sechs Absätzen
            $key = $at === 'Ingress' ? 'Ingress:'.intdiv($i, 6) : $at;
            $texts[$key] = ($texts[$key] ?? '')."\n".$paragraph;
            $hits = count(array_filter($words, fn (string $w): bool => mb_stripos($paragraph, $w) !== false));
            $scores[$key] = ($scores[$key] ?? 0) + $hits * (str_starts_with($paragraph, '#') ? 3 : 1);
        }
        arsort($scores);
        $out = [];
        foreach (array_slice(array_filter($scores), 0, 3, true) as $key => $score) {
            $location = str_starts_with((string) $key, 'Ingress:') ? null : (string) $key;
            $out[] = [$row->title, $row->publisher, $row->label, $location, trim((string) preg_replace('/^#+ /m', '', Textstelle::withoutNotes($texts[$key]))), Treffer::page($row->act_key, $row, $location)];
        }

        return $out;
    }

    private function add(string $title, string $publisher, ?string $version, ?string $location, string $text, ?string $url): void
    {
        $text = mb_substr($text, 0, self::MAX_EACH);
        if ($text === '' || Personenangaben::in($text)) {
            return;
        }
        $this->found["{$publisher}|{$title}|".($location ?? hash('xxh64', $text))] ??= ['erlass' => $title, 'herausgeber' => $publisher, 'fassung' => $version, 'stelle' => $location, 'text' => $text, 'url' => $url];
    }
}
