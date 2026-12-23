<?php

namespace App\Nachfuehrung;

use App\Models\Erlass;
use App\Models\Fassung;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;

/** Neue Konsolidierungen des Bundesrechts über den SPARQL-Endpunkt von Fedlex; der Text kommt aus der amtlichen HTML-Fassung. */
final class Fedlex
{
    private const ENDPOINT = 'https://fedlex.data.admin.ch/sparqlendpoint';

    /**
     * Eine einzige Abfrage für alle Erlasse.
     *
     * @param  Collection<int, Erlass>  $acts
     * @return array<string, list<array{nummer: string, ab: string, html: string, seite: string}>> je Erlass alle in Kraft stehenden Fassungen, älteste zuerst
     */
    public function versions(Collection $acts): array
    {
        $paths = [];
        foreach ($acts as $act) {
            $url = (string) Fassung::query()->where('legal_act_id', $act->id)->where('source_url', 'like', 'https://www.fedlex.admin.ch/eli/cc/%')->value('source_url');
            if (preg_match('#/eli/cc/([0-9_/]+)/\d{8}/de$#', $url, $m) === 1) {
                $paths[$m[1]] = $act->id;
            }
        }
        if ($paths === []) {
            return [];
        }
        $values = implode(' ', array_map(fn (string $p): string => "<https://fedlex.data.admin.ch/eli/cc/{$p}>", array_keys($paths)));
        $query = <<<SPARQL
            PREFIX jolux: <http://data.legilux.public.lu/resource/ontology/jolux#>
            SELECT DISTINCT ?act ?date ?url WHERE {
              VALUES ?act { {$values} }
              ?c jolux:isMemberOf ?act ; jolux:dateApplicability ?date ; jolux:isRealizedBy ?e .
              ?e jolux:language <http://publications.europa.eu/resource/authority/language/DEU> ; jolux:isEmbodiedBy ?m .
              ?m jolux:userFormat <https://fedlex.data.admin.ch/vocabulary/user-format/html> ; jolux:isExemplifiedBy ?url .
            } ORDER BY ?act ?date
            SPARQL;
        $rows = json_decode(Abruf::get(self::ENDPOINT, ['query' => $query], 'application/sparql-results+json'), true)['results']['bindings'] ?? throw new RuntimeException('Unerwartete Antwort von Fedlex.');
        $out = [];
        foreach ($rows as $row) {
            $path = str_replace('https://fedlex.data.admin.ch/eli/cc/', '', (string) $row['act']['value']);
            $from = substr((string) $row['date']['value'], 0, 10);
            if (! isset($paths[$path]) || ! Carbon::canBeCreatedFromFormat($from, 'Y-m-d') || $from > now()->toDateString()) {
                continue;   // künftige Fassungen erst, wenn sie gelten
            }
            $number = str_replace('-', '', $from);
            // je Datum eine HTML-Datei, die letzte gewinnt
            $out[$paths[$path]][$number] = ['nummer' => $number, 'ab' => $from, 'html' => (string) $row['url']['value'], 'seite' => "https://www.fedlex.admin.ch/eli/cc/{$path}/{$number}/de"];
        }

        return array_map(array_values(...), $out);
    }

    /**
     * @param  array{nummer: string, ab: string, html: string, seite: string}  $version
     * @return array<string, mixed> Angaben für die Fassung
     */
    public function fetch(array $version): array
    {
        $html = Abruf::get($version['html']);
        $text = FedlexText::markdown($html) ?? throw new RuntimeException('Der Text hat nicht den erwarteten Aufbau.');

        return [
            'label' => 'Stand '.implode('.', array_reverse(explode('-', $version['ab']))), 'supplement_number' => $version['nummer'], 'valid_from' => $version['ab'], 'source_url' => $version['seite'],
            'file_type' => 'HTML', 'file_sha256' => hash('sha256', $html), 'paragraph_count' => $text['absaetze'], 'footnote_count' => $text['fussnoten'], 'text_markdown' => $text['markdown'],
            'extra' => ['text' => ['artikel' => $text['artikel']]],
        ];
    }
}
