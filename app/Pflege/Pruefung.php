<?php

namespace App\Pflege;

use App\Fachlogik\Texte;
use App\Fachlogik\Textstelle;
use App\Fachlogik\Titelsuche;
use Illuminate\Support\Facades\DB;

/**
 * Prüft Einträge eines Inhaltspakets: Pflichtfelder, Schlüssel, Fundstellen, Stellen in der geltenden Fassung und Suchmuster.
 * Fehler verhindern die Übernahme, Warnungen nicht.
 */
final class Pruefung
{
    private const CITATION = '/^((LS|SR) \d[\d.]*\d( \(Anhang\))?( \/ \d[\d.]*\d)*|LS 1[0-9]{2}|kommunal|Bildungsratsbeschlüsse)$/u';

    private const LOCATION = '/^(§ \d+( [a-z])?\.|Art\. \d+[a-z]*|Ingress|suche:.+)$/u';

    /** @var array<string, string> Fundstelle → Erlass */
    private array $acts;

    /** @var list<array{string, string}> */
    private array $messages = [];

    public function __construct(private readonly Texte $texts = new Texte)
    {
        $this->acts = DB::table('legal_acts')->whereNotNull('citation')->pluck('id', 'citation')->all();
    }

    /**
     * @param  array<array-key, mixed>  $raw  Eintrag wie geliefert
     * @param  list<string>  $hierarchies  Schlüssel, die im selben Paket kommen
     * @return array{outcome: 'ok'|'warning'|'error', messages: list<string>}
     */
    public function check(string $list, array $raw, array $hierarchies = []): array
    {
        $this->messages = [];
        $entry = Format::canonical($list, $raw);
        foreach (Format::unknown($list, $raw) as $field) {
            $this->error("Unbekanntes Feld «{$field}»");
        }
        match ($list) {
            'norm_hierarchies' => $this->hierarchy($entry),
            'parent_guide_topics' => $this->topic($entry, $hierarchies),
            'mandatory_documents' => $this->mandatory($entry),
            'template_entries' => $this->template($entry),
            default => $this->basis($entry),
        };
        $levels = array_column($this->messages, 0);

        return ['outcome' => in_array('error', $levels, true) ? 'error' : ($levels === [] ? 'ok' : 'warning'), 'messages' => array_values(array_unique(array_column($this->messages, 1)))];
    }

    /** @param  array<string, mixed>  $h */
    private function hierarchy(array $h): void
    {
        $this->required($h, ['hierarchy_key', 'title', 'hierarchy_group', 'levels']);
        $this->key($h['hierarchy_key'] ?? '');
        $levels = count($h['levels'] ?? []);
        $nodes = [];
        foreach ($h['nodes'] ?? [] as $node) {
            $key = $node['node_key'] ?? '?';
            $at = "Knoten «{$key}»: ";
            $this->required($node, ['node_key', 'title'], $at);
            if (isset($nodes[$key])) {
                $this->error("{$at}Schlüssel doppelt");
            }
            $nodes[$key] = $node;
            $level = $node['level_index'] ?? -1;
            if ($level < 0 || $level >= max(1, $levels)) {
                $this->error("{$at}Ebene {$level} ausserhalb 0 bis ".($levels - 1));
            }
            $this->pattern($node, $at);
            $this->address($node['external_url'] ?? null, $at);
            $citation = $node['citation'] ?? null;
            if ($citation !== null) {
                $this->citation($citation, null, $at);
            }
            if ($citation === 'kommunal' && ! isset($node['match_pattern'])) {
                $this->warning("{$at}kommunal ohne Suchmuster, es erscheinen keine Beispiele");
            }
            foreach ($node['links'] ?? [] as $link) {
                $this->required($link, ['title'], "{$at}Liste: ");
                $this->address($link['url'] ?? null, $at);
            }
        }
        $pairs = [];
        foreach ($h['edges'] ?? [] as $edge) {
            $pair = ($edge['from_node_key'] ?? '?').' → '.($edge['to_node_key'] ?? '?');
            $at = "Verbindung «{$pair}»: ";
            foreach (['from_node_key', 'to_node_key'] as $field) {
                if (! isset($nodes[$edge[$field] ?? ''])) {
                    $this->error("{$at}«".($edge[$field] ?? '').'» ist kein Knoten dieser Hierarchie');
                }
            }
            if (($edge['from_node_key'] ?? null) === ($edge['to_node_key'] ?? null)) {
                $this->error("{$at}zeigt auf sich selbst");
            }
            if (isset($pairs[$pair])) {
                $this->error("{$at}doppelt");
            }
            $pairs[$pair] = true;
            $this->required($edge, ['relation'], $at);
            if (isset($edge['relation_type']) && ! isset(Format::RELATION_TYPES[$edge['relation_type']])) {
                $this->error("{$at}Linienart «{$edge['relation_type']}» unbekannt");
            }
            $municipal = ($nodes[$edge['from_node_key'] ?? '']['citation'] ?? null) === 'kommunal';
            if (! isset($edge['evidences']) && ! $municipal) {
                $this->warning("{$at}ohne Belegstelle");
            }
            foreach ($edge['evidences'] ?? [] as $evidence) {
                $this->provision($evidence, $at);
                if (! in_array($evidence['side'] ?? 'from', ['from', 'to', 'other'], true)) {
                    $this->error("{$at}Seite «{$evidence['side']}», erlaubt sind from, to und other");
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $t
     * @param  list<string>  $hierarchies
     */
    private function topic(array $t, array $hierarchies): void
    {
        $this->required($t, ['topic_key', 'title', 'questions']);
        $this->key($t['topic_key'] ?? '');
        if (! in_array($t['audience'] ?? 'parents', ['parents', 'school_leaders'], true)) {
            $this->error("Zielgruppe «{$t['audience']}», erlaubt sind parents und school_leaders");
        }
        $known = [...$hierarchies, ...DB::table('norm_hierarchies')->whereNull('deleted_at')->pluck('hierarchy_key')->all()];
        foreach (array_diff($t['hierarchy_keys'] ?? [], $known) as $key) {
            $this->error("Normenhierarchie «{$key}» gibt es nicht");
        }
        $this->pattern($t);
        foreach ($t['provisions'] ?? [] as $provision) {
            $this->provision($provision, 'Rechtsstelle: ');
        }
        foreach ($t['notes'] ?? [] as $note) {
            $at = 'Hinweis «'.($note['title'] ?? '?').'»: ';
            $this->required($note, ['title', 'publisher_name', 'url', 'note'], $at);
            $this->address($note['url'] ?? null, $at);
        }
    }

    /** @param  array<string, mixed>  $d */
    private function mandatory(array $d): void
    {
        $this->required($d, ['document_key', 'document', 'obligation', 'intake', 'category_number']);
        $this->key($d['document_key'] ?? '');
        if (! in_array($d['obligation'] ?? 'P', ['P', 'B', 'O'], true)) {
            $this->error("Stufe «{$d['obligation']}», erlaubt sind P, B und O");
        }
        if (! in_array($d['document_class'] ?? 'A', Format::DOCUMENT_CLASSES, true)) {
            $this->error("Dokumenttyp «{$d['document_class']}», erlaubt sind A, A/B, B und C");
        }
        if (isset($d['category_number']) && ! isset($d['category_title']) && DB::table('mandatory_document_categories')->where('number', $d['category_number'])->doesntExist()) {
            $this->error("Kategorie {$d['category_number']} gibt es nicht; für eine neue ist «category_title» nötig");
        }
        $this->pattern($d);
        $this->address($d['source_url'] ?? null);
    }

    /** @param  array<string, mixed>  $e */
    private function template(array $e): void
    {
        $this->required($e, ['entry_key', 'title', 'area_number', 'area_title']);
        $this->key($e['entry_key'] ?? '');
        if (! isset(Format::ACT_TYPES[$e['act_type'] ?? 'municipal_act'])) {
            $this->error("Art «{$e['act_type']}» gibt es nicht");
        }
        if (! in_array($e['document_class'] ?? 'A', Format::DOCUMENT_CLASSES, true)) {
            $this->error("Dokumenttyp «{$e['document_class']}», erlaubt sind A, A/B, B und C");
        }
        // Neue Einträge des Musters können dem Pflichtkatalog vorausgehen; ihr eigener Schlüssel bleibt beim Bearbeiten gültig
        if (isset($e['document_key']) && DB::table('mandatory_documents')->where('document_key', $e['document_key'])->doesntExist()
            && DB::table('template_entries')->where('entry_key', $e['entry_key'] ?? '')->where('document_key', $e['document_key'])->doesntExist()) {
            $this->error("Eintrag «{$e['document_key']}» gibt es im Pflichtkatalog nicht");
        }
        // Ohne Nummer: Führungsdokumente, die nicht in die Rechtssammlung gehören (CX21)
        if (isset($e['number']) && preg_match('/^\d{1,3}(\.\d{1,3}){1,3}$/', $e['number']) !== 1) {
            $this->error("Nummer «{$e['number']}»: erwartet wird z. B. 120.1 oder 120.1.1");
        }
        if (isset($e['number']) && DB::table('template_entries')->where('number', $e['number'])->where('entry_key', '<>', $e['entry_key'] ?? '')->whereNull('deleted_at')->exists()) {
            $this->error("Die Nummer {$e['number']} ist schon vergeben");
        }
        $this->pattern($e);
    }

    /** @param  array<string, mixed>  $b */
    private function basis(array $b): void
    {
        $this->required($b, ['number', 'legal_area_number', 'citation', 'title']);
        $this->citation($b['citation'] ?? '', null);
        $this->address($b['source_url'] ?? null);
        if (isset($b['legal_area_number']) && DB::table('legal_areas')->where('number', $b['legal_area_number'])->doesntExist()) {
            $this->error("Sachbereich {$b['legal_area_number']} gibt es nicht");
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  list<string>  $fields
     */
    private function required(array $entry, array $fields, string $at = ''): void
    {
        foreach ($fields as $field) {
            if (! isset($entry[$field])) {
                $this->error("{$at}Pflichtfeld «{$field}» fehlt");
            }
        }
    }

    private function key(string $key): void
    {
        if ($key !== '' && preg_match('/^[a-z0-9][a-z0-9_-]{0,79}$/', $key) !== 1) {
            $this->error("Schlüssel «{$key}»: erlaubt sind Kleinbuchstaben, Ziffern, - und _");
        }
    }

    /** @param  array<string, mixed>  $provision */
    private function provision(array $provision, string $at): void
    {
        $this->required($provision, ['citation', 'location'], $at);
        if (isset($provision['citation'], $provision['location'])) {
            $this->citation($provision['citation'], $provision['location'], $at);
        }
    }

    private function citation(string $citation, ?string $location, string $at = ''): void
    {
        if ($citation === '') {
            return;
        }
        if (preg_match(self::CITATION, $citation) !== 1) {
            $this->error("{$at}Fundstelle «{$citation}» hat kein gültiges Format (LS …, SR …, kommunal, Bildungsratsbeschlüsse)");

            return;
        }
        $first = explode(' / ', $citation)[0];
        $act = $this->acts[$first] ?? null;
        if (preg_match('/^(LS|SR)/', $first) === 1 && $act === null) {
            // Belegstellen brauchen den Erlass; ein Knoten ohne erfassten Erlass ist möglich
            $location === null ? $this->warning("{$at}{$first} ist noch nicht erfasst") : $this->error("{$at}{$first} ist noch nicht erfasst, die Stelle lässt sich nicht belegen");
        }
        if ($location === null || $act === null) {
            return;
        }
        if (preg_match(self::LOCATION, $location) !== 1) {
            $this->warning("{$at}Stelle «{$location}», erwartet wird «§ 12.», «§ 41 a.», «Art. 62», «Ingress» oder «suche:…»");
        }
        $text = $this->texts->latest($act);
        if ($text === null || Textstelle::text($text['text'], $location) === '') {
            $this->warning("{$at}{$first} {$location} steht nicht in der geltenden Fassung");
        }
    }

    /** @param  array<string, mixed>  $entry */
    private function pattern(array $entry, string $at = ''): void
    {
        foreach (['match_pattern', 'uncertain_pattern', 'exclusion_pattern'] as $field) {
            if (isset($entry[$field]) && ! Titelsuche::valid($entry[$field])) {
                $this->error("{$at}«{$field}» ist kein gültiger regulärer Ausdruck");
            }
        }
    }

    private function address(?string $url, string $at = ''): void
    {
        if ($url !== null && (filter_var($url, FILTER_VALIDATE_URL) === false || preg_match('#^https?://#i', $url) !== 1)) {
            $this->error("{$at}Adresse «{$url}» ist nicht gültig (http oder https)");
        }
    }

    private function error(string $text): void
    {
        $this->messages[] = ['error', $text];
    }

    private function warning(string $text): void
    {
        $this->messages[] = ['warning', $text];
    }
}
