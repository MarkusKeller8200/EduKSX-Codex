<?php

namespace App\Pflege;

/** Angaben zur Herkunft einer Rechtsgrundlage (Ebene, Publikationsstelle, Direktlinks), hergeleitet aus der Fundstelle. */
final class Herkunft
{
    private const ZH_LEX = 'http://www.zhlex.zh.ch/Erlass.html?Open&Ordnr=';

    /**
     * @param  array<string, mixed>  $basis
     * @return array<string, mixed>
     */
    public static function of(array $basis): array
    {
        $citation = (string) $basis['citation'];
        $url = isset($basis['source_url']) ? (string) $basis['source_url'] : null;
        $location = (string) ($basis['location'] ?? '');
        preg_match('/\(([A-ZÄÖÜ][A-Za-zÄÖÜäöü]{1,7})\)/u', (string) $basis['title'], $short);
        $out = ['quelle_url' => $url, 'erlass' => $basis['title'], 'abk' => $short[1] ?? '', 'direkt' => [], 'klasse' => 'A', 'brb' => false];

        if (str_starts_with($location, 'BRB') || $citation === 'Bildungsratsbeschlüsse') {
            return [
                ...$out, 'brb' => true, 'klasse' => 'B', 'ebene' => 'Kanton', 'herkunft' => 'Bildungsrat', 'herausgeber' => 'Bildungsrat', 'version' => $location,
                'publikationsstelle' => 'Bildungsratsbeschlüsse (zh.ch), Schulblatt', 'downloadort' => $url, 'direkt' => $url === null ? [] : [['text' => $location ?: 'Beschluss', 'url' => $url]],
            ];
        }
        if ($citation === 'kommunal') {
            return [
                ...$out, 'ebene' => 'Gemeinde', 'herkunft' => 'Kommunal', 'herausgeber' => 'Schulgemeinde (Schule XYZ)',
                'publikationsstelle' => 'Amtliches Publikationsorgan der Gemeinde', 'downloadort' => 'Rechtssammlung der Schule XYZ',
            ];
        }
        if (str_starts_with($citation, 'SR')) {
            $treaty = str_starts_with($citation, 'SR 0.');

            return [
                ...$out, 'ebene' => $treaty ? 'International' : 'Bund', 'herkunft' => 'Fedlex', 'publikationsstelle' => 'Fedlex SR (Erstpublikation AS)', 'downloadort' => $url,
                'herausgeber' => $treaty ? 'Vertragsstaaten (Genehmigung Bundesversammlung)' : (stripos((string) $basis['title'], 'verordnung') !== false ? 'Bundesrat' : 'Bundesversammlung'),
                'direkt' => $url === null ? [] : [['text' => "Fedlex {$citation}", 'url' => $url]],
            ];
        }
        preg_match_all('/\d{3}(?:\.\d+)*/', $citation, $numbers);
        $links = array_map(fn (string $n): array => ['text' => "ZH-Lex LS {$n}", 'url' => self::ZH_LEX.$n], $numbers[0]);

        return [
            ...$out, 'ebene' => 'Kanton', 'herkunft' => 'ZH-Lex', 'publikationsstelle' => 'ZH-Lex LS (Erstpublikation OS)', 'direkt' => $links, 'downloadort' => $links[0]['url'] ?? $url,
            'herausgeber' => stripos((string) $basis['title'], 'verordnung') !== false ? 'Regierungsrat' : 'Kantonsrat',
        ];
    }
}
