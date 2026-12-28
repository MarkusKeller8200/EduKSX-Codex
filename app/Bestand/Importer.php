<?php

namespace App\Bestand;

use App\Fachlogik\Rechtsaenderung;
use App\Support\Bereiche;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Bestandsdaten des Prototyps in die normalisierten Tabellen übernehmen (#21). Läuft in einer Transaktion; die IDs sind aus
 * dem fachlichen Schlüssel abgeleitet (UUID v5) und bleiben darum bei jeder Übernahme gleich.
 *
 * Abgeleitete Angaben (Beispiele, Themen, Zuordnung Pflichtkatalog, Rechtsänderungen) werden nicht übernommen, sondern
 * in App\Fachlogik berechnet; ParitaetTest vergleicht beides.
 */
final class Importer
{
    private const NAMESPACE = 'c0dec0de-0000-5000-8000-000000000000';

    /** Tabellen in der Reihenfolge zum Leeren */
    public const TABLES = [
        'parent_guide_documents', 'parent_guide_provisions', 'guide_topic_notes', 'parent_guide_topic_hierarchies', 'parent_guide_topics',
        'matrix_cell_acts', 'matrix_cells', 'matrix_rows', 'mandatory_document_assessments', 'change_review_items', 'mandatory_documents',
        'mandatory_document_categories', 'guideline_checks', 'guideline_rules', 'collection_analyses', 'hierarchy_edge_evidences',
        'hierarchy_edges', 'hierarchy_node_links', 'hierarchy_nodes', 'norm_hierarchy_versions', 'norm_hierarchies', 'legal_bases',
        'publication_sources', 'source_classes', 'act_references', 'act_version_differences', 'act_versions', 'legal_act_topics', 'legal_acts',
        'legal_areas', 'topics', 'sections', 'publishers', 'school_sites', 'school_community_members', 'school_communities', 'municipalities',
        'reference_data',
    ];

    /** @var array<string, list<array<string, mixed>>> */
    private array $rows = [];

    /** @var array<string, string> Gemeindename → ID */
    private array $municipality = [];

    /** @var array<string, string> Kurz- und Vollname der Schulgemeinde → ID */
    private array $community = [];

    /** @var array<string, string> Schlüssel des Erlasses → ID */
    private array $act = [];

    /** @var array<string, list<array{id: string, titel: string, url: string|null}>> Herausgeber → Dokumente */
    private array $documents = [];

    private string $today = '';

    /** @return array<string, int> Anzahl Zeilen je Tabelle */
    public function run(): array
    {
        $data = Quelle::read('codex.json.gz');
        $content = Quelle::read('inhalte.json.gz');
        $this->today = now()->toDateString();

        return DB::transaction(function () use ($data, $content): array {
            DB::statement('TRUNCATE '.implode(', ', array_map(fn (string $t): string => "\"{$t}\"", self::TABLES)).' CASCADE');
            $this->directory($data);
            $this->collections($data);
            $this->law($data);
            $this->hierarchies($data, $content);
            $this->catalogue($data, $content);
            $this->guides($data, $content);
            $this->matrix($data);
            $this->reference($data);
            $counts = $this->flush();
            app(Rechtsaenderung::class)->storeAll();
            Bereiche::flush();

            return $counts;
        });
    }

    public static function id(string $table, string $key): string
    {
        $hash = sha1(hex2bin(str_replace('-', '', self::NAMESPACE))."{$table}:{$key}");

        return sprintf('%s-%s-5%s-%s%s-%s', substr($hash, 0, 8), substr($hash, 8, 4), substr($hash, 13, 3),
            dechex((hexdec($hash[16]) & 0x3) | 0x8), substr($hash, 17, 3), substr($hash, 20, 12));
    }

    /** @param  array<string, mixed>  $row */
    private function add(string $table, array $row): void
    {
        $this->rows[$table][] = $row;
    }

    /** @return array<string, int> */
    private function flush(): array
    {
        $counts = [];
        foreach (array_reverse(self::TABLES) as $table) {
            $rows = $this->rows[$table] ?? [];
            if ($rows === []) {
                continue;
            }
            // Zeilen mit gleichen Spalten zusammen einfügen, damit Vorgabewerte der Datenbank gelten
            $groups = [];
            foreach ($rows as $row) {
                ksort($row);
                $groups[implode(',', array_keys($row))][] = $row;
            }
            foreach ($groups as $group) {
                $size = max(1, intdiv(60000, count($group[0])));
                foreach (array_chunk($group, min($size, 500)) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }
            $counts[$table] = count($rows);
        }
        $this->rows = [];

        return $counts;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private static function records(array $data, string $path): array
    {
        $value = data_get($data, $path);

        return is_array($value) ? array_values($value) : [];
    }

    /** @param  array<string, mixed>  $data */
    private function directory(array $data): void
    {
        foreach (self::records($data, 'gemeinden') as $i => $g) {
            $id = self::id('municipalities', $g['gemeinde']);
            $this->municipality[$g['gemeinde']] = $id;
            $this->add('municipalities', [
                'id' => $id, 'position' => $i,
                'is_unified_municipality' => str_starts_with((string) $g['einheit'], 'Einheitsgemeinde'),
                'primary_school_provider' => $g['schultraeger']['primar'] ?? null, 'secondary_school_provider' => $g['schultraeger']['sek'] ?? null,
                'primary_provider_code' => $g['traeger_karte']['P'][0]['code'] ?? null, 'secondary_provider_code' => $g['traeger_karte']['S'][0]['code'] ?? null,
                ...Felder::toRow('municipalities', $g, ['schultraeger']),
            ]);
        }
        foreach (self::records($data, 'schulgemeinden') as $i => $s) {
            $id = self::id('school_communities', $s['name']);
            $this->community[$s['name']] = $id;
            $this->add('school_communities', ['id' => $id, 'position' => $i, ...Felder::toRow('school_communities', $s, ['mitglieder', 'mitglieder_unsicher', 'kuerzel'])]);
            foreach (['mitglieder' => true, 'mitglieder_unsicher' => false] as $key => $confirmed) {
                foreach ($s[$key] ?? [] as $n => $name) {
                    $this->add('school_community_members', ['school_community_id' => $id, 'municipality_id' => $this->municipality[$name] ?? throw new RuntimeException("Unbekannte Gemeinde «{$name}»."), 'is_confirmed' => $confirmed, 'position' => $n]);
                }
            }
        }
        $this->sites($data);
    }

    /** @param  array<string, mixed>  $data */
    private function sites(array $data): void
    {
        $byBfs = [];
        $seen = [];
        foreach (self::records($data, 'gemeinden') as $g) {
            $byBfs[$g['bfs'] ?? 0] = $this->municipality[$g['gemeinde']];
        }
        foreach (['verwaltungen', 'anlagen'] as $list) {
            $main = $list === 'verwaltungen';
            foreach (self::records($data, "standorte.{$list}") as $i => $s) {
                $row = Felder::toRow('school_sites', $s, $main ? ['titel', ...(count($s['websites']) > 1 ? [] : ['websites'])] : ['name', 'quelle'], $main ? ['standort_art' => ['site_type', 'verwaltung'], 'abweichung_m' => ['position_accuracy_m', 'i']] : ['kategorie' => ['site_type', 'anlage'], 'website' => ['website_url', 's']]);
                $address = array_values($s['adresse'] ?? []);
                if (count($address) === 2 && preg_match('/^(\d{4}) (.+)$/', (string) $address[1], $m) === 1) {
                    $row += ['street' => $address[0], 'postal_code' => $m[1], 'locality' => $m[2]];
                    $extra = Felder::json($row['extra']);
                    unset($extra['adresse']);
                    $row['extra'] = json_encode((object) $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                }
                // einzelne Schlüssel kommen im Verzeichnis doppelt vor: mit Zähler eindeutig machen, Anzeige behält den Schlüssel
                $key = $s['id'];
                for ($n = 2; isset($seen[$key]); $n++) {
                    $key = "{$s['id']}#{$n}";
                }
                $seen[$key] = true;
                $provider = $main ? (string) ($s['traeger']['name'] ?? '') : (string) ($s['traeger'] ?? '');
                $this->add('school_sites', [
                    'id' => self::id('school_sites', $key), 'position' => $i, 'is_main_administration' => $main,
                    'name' => $main ? $s['titel'] : $s['name'], 'source' => $main ? 'Schulverzeichnis der Bildungsdirektion' : $s['quelle'],
                    'municipality_id' => $byBfs[$s['bfs_nr'] ?? -1] ?? $this->municipality[$s['gemeinde'] ?? ''] ?? null,
                    'school_community_id' => $this->community[$provider] ?? null, 'provider_municipality_id' => $this->municipality[$provider] ?? null,
                    'provider_type' => str_contains((string) ($s['quelle'] ?? ''), 'Privatschulen') ? 'private' : 'public',
                    ...(isset($row['site_type']) ? [] : ['site_type' => $main ? 'other' : 'school_building']), ...$row, 'site_key' => $key,
                    ...(isset($s['egid']) ? ['egid' => (int) $s['egid']] : []),
                    ...(($s['websites'][0] ?? '') !== '' ? ['website_url' => $s['websites'][0]] : []),
                ]);
            }
        }
    }

    /** @param  array<string, mixed>  $data */
    private function collections(array $data): void
    {
        foreach (self::records($data, 'organisationen') as $i => $o) {
            $id = self::id('publishers', $o['id']);
            $political = $o['typ'] === 'Politische Gemeinde';
            $theme = $o['theme'] ?? [];
            unset($theme['logo']);   // Wappen und Logos werden nicht übernommen (docs/LIZENZEN.md)
            $this->add('publishers', [
                'id' => $id, 'position' => $i, 'level' => 'municipal', 'authority' => 'municipal_body',
                'municipality_id' => $political ? $this->municipality[$o['gemeinden'][0]] ?? null : null,
                'school_community_id' => $political ? null : $this->community[$o['name']] ?? null,
                ...Felder::toRow('publishers', ['theme' => $theme, ...$o, ...['theme' => $theme]], [
                    'sections', 'anzahl_dokumente', 'anzahl_rubriken', 'max_tiefe', 'leitfaden', 'arten', 'typen', 'analysen', 'analyse_version', 'analysiert_am', 'befunde',
                ]),
            ]);
            foreach ($o['sections'] as $n => $section) {
                $this->section($id, $o['id'], null, $section, $n, (string) $n);
            }
            $last = null;
            foreach ($o['analysen'] as $a) {
                $last = self::id('collection_analyses', "{$o['id']}:{$a['version']}");
                $this->add('collection_analyses', [
                    'id' => $last, 'publisher_id' => $id, 'max_depth' => $o['max_tiefe'], 'findings' => Felder::pgArray($o['befunde'] ?? []),
                    'type_counts' => json_encode((object) $o['arten'], JSON_THROW_ON_ERROR), ...Felder::toRow('collection_analyses', $a),
                ]);
            }
            foreach ($o['leitfaden'] as $n => $check) {
                $rule = self::id('guideline_rules', "{$check['ziffer']}:{$check['titel']}");
                if (! in_array($rule, array_column($this->rows['guideline_rules'] ?? [], 'id'), true)) {
                    $this->add('guideline_rules', ['id' => $rule, 'clause' => $check['ziffer'], 'title' => $check['titel'], 'position' => $n]);
                }
                $this->add('guideline_checks', ['id' => self::id('guideline_checks', "{$last}:{$rule}"), 'collection_analysis_id' => $last, 'guideline_rule_id' => $rule,
                    'status' => Felder::LISTEN['pruefung'][$check['status']], 'text' => $check['text']]);
            }
        }
    }

    /** @param  array<string, mixed>  $section */
    private function section(string $publisherId, string $publisher, ?string $parent, array $section, int $position, string $path): void
    {
        $id = self::id('sections', "{$publisher}:{$path}");
        $this->add('sections', ['id' => $id, 'publisher_id' => $publisherId, 'parent_id' => $parent, 'number' => $section['nummer'] ?? null, 'title' => $section['titel'], 'position' => $position]);
        foreach ($section['dokumente'] as $i => $d) {
            // gleiche Titel mehrfach in einer Sammlung: Schlüssel mit Zähler
            $key = $d['vid'];
            for ($n = 2; isset($this->act[$key]); $n++) {
                $key = "{$d['vid']}#{$n}";
            }
            $actId = $this->act[$key] = self::id('legal_acts', $key);
            $this->documents[$publisher][] = ['id' => $actId, 'titel' => $d['titel'], 'url' => $d['url'] ?? null];
            $version = $d['versionen'][0];
            $this->add('legal_acts', ['id' => $actId, 'publisher_id' => $publisherId, 'section_id' => $id, 'position' => $i,
                ...Felder::toRow('legal_acts', ['vid' => $key] + $d, ['versionen', 'anzahl_versionen', 'version', 'veroeffentlicht', 'gueltig_seit', 'url', 'datum_herkunft', 'groesse', 'datum']),
            ]);
            foreach ($d['versionen'] as $n => $version) {
                $this->add('act_versions', [
                    'id' => self::id('act_versions', "{$key}:{$n}"), 'legal_act_id' => $actId, 'position' => $n,
                    ...Felder::toRow('act_versions', [...$version, ...($n === 0 ? array_intersect_key($d, ['groesse' => 1, 'datum' => 1]) : [])]),
                    'date_origin' => $d['datum_herkunft'] ?? null,
                ]);
            }
        }
        foreach ($section['kinder'] as $n => $child) {
            $this->section($publisherId, $publisher, $id, $child, $n, "{$path}.{$n}");
        }
    }

    /** @param  array<string, mixed>  $data */
    private function law(array $data): void
    {
        foreach ([
            ['bund', 'federal', 'parliament', 'Bund', 'Schweizerische Eidgenossenschaft', 'https://www.fedlex.admin.ch'],
            ['kanton-zh', 'cantonal', 'government', 'Kanton', 'Kanton Zürich', 'https://www.zh.ch/de/politik-staat/gesetze-beschluesse/gesetzessammlung.html'],
        ] as $i => [$key, $level, $authority, $type, $name, $url]) {
            $this->add('publishers', ['id' => self::id('publishers', $key), 'publisher_key' => $key, 'level' => $level, 'authority' => $authority, 'publisher_type' => $type,
                'name' => $name, 'short_name' => $type, 'legal_collection_url' => $url, 'position' => 1000 + $i]);
        }
        foreach (self::records($data, 'rechtsgrundlagen.sachbereiche') as $area) {
            $this->add('legal_areas', ['id' => self::id('legal_areas', (string) $area['nr']), 'number' => $area['nr'], 'title' => $area['titel']]);
        }

        /** @var array<string, array<string, mixed>> $texts */
        $texts = data_get($data, 'texte.erlasse');
        $byCitation = [];
        foreach ($texts as $key => $text) {
            $byCitation[$text['fundstelle']] = ['key' => (string) $key, ...$text];
        }
        $versions = [];
        $entries = self::records($data, 'rechtsgrundlagen.eintraege');
        foreach ($entries as $entry) {
            $citation = self::firstCitation((string) $entry['fundstelle']);
            if ($citation !== null && ! isset($versions[$citation])) {
                $versions[$citation] = $entry['versionen'];
                $byCitation[$citation] ??= ['key' => self::actKey($citation), 'titel' => $entry['titel'], 'fundstelle' => $citation, 'fassungen' => []];
                $byCitation[$citation]['eintrag'] = $entry;
            }
        }
        $position = 0;
        foreach ($byCitation as $citation => $text) {
            $this->lawAct((string) $citation, $text, $versions[$citation] ?? [], $position++);
        }
        foreach ($entries as $entry) {
            $citation = self::firstCitation((string) $entry['fundstelle']);
            $this->add('legal_bases', [
                'id' => self::id('legal_bases', (string) $entry['nr']), 'legal_area_id' => self::id('legal_areas', (string) $entry['sachbereich']),
                'legal_act_id' => $citation !== null ? $this->act[self::actKey($citation)] : null, 'content_status' => 'published', 'published_at' => now(),
                ...Felder::toRow('legal_bases', $entry, ['sachbereich', 'versionen', 'anzahl_versionen', 'themen', ...($entry['versionen'] !== [] ? ['version', 'veroeffentlicht'] : [])]),
            ]);
        }
        foreach (self::records($data, 'rechtsgrundlagen.quellenklassen') as $class) {
            $this->add('source_classes', ['id' => self::id('source_classes', $class['klasse']), 'code' => $class['klasse'], 'title' => $class['titel'], 'intake' => $class['aufnahme']]);
        }
        foreach (self::records($data, 'rechtsgrundlagen.quellenkatalog') as $i => $source) {
            $row = Felder::toRow('publication_sources', $source, ['klasse']);
            $row['extra'] = json_encode(['_position' => $i, ...Felder::json($row['extra'])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $this->add('publication_sources', ['id' => self::id('publication_sources', "{$i}:{$source['name']}"), 'source_class_id' => self::id('source_classes', $source['klasse']), ...$row]);
        }
    }

    /**
     * @param  array<string, mixed>  $text
     * @param  list<array<string, mixed>>  $versions
     */
    private function lawAct(string $citation, array $text, array $versions, int $position): void
    {
        $key = self::actKey($citation);
        $id = $this->act[$key] = self::id('legal_acts', $key);
        $federal = str_starts_with($citation, 'SR');
        $entry = $text['eintrag'] ?? [];
        $title = (string) $text['titel'];
        $this->add('legal_acts', [
            'id' => $id, 'publisher_id' => self::id('publishers', $federal ? 'bund' : 'kanton-zh'), 'act_key' => $key, 'title' => $title, 'position' => $position,
            'citation' => $citation, 'order_number' => substr($citation, 3), 'abbreviation' => $entry['abk'] ?? (preg_match('/\(([^()]+)\)$/', $title, $m) === 1 ? $m[1] : null),
            'act_type' => match (true) {
                str_contains($title, 'verfassung') => 'constitution', preg_match('/verordnung|reglement/iu', $title) === 1 => 'ordinance', default => 'statute',
            },
            'source_class' => $entry['klasse'] ?? 'A', 'issuer' => $entry['herausgeber'] ?? null, 'publication_place' => $entry['publikationsstelle'] ?? null,
            'bindingness' => 'rechtsverbindlich', 'has_full_text' => $text['fassungen'] !== [], 'is_verified' => (bool) ($entry['geprueft'] ?? false),
            'document_class' => 'A',
            ...Felder::toRow('', array_intersect_key($text, ['titel_amtlich' => 1, 'quelle' => 1, 'fassungen_gesamt' => 1, 'voll' => 1, 'ordnungsnummer' => 1])),
        ]);
        foreach ($text['verweise'] ?? [] as $n => [$target, $count]) {
            $this->add('act_references', ['id' => self::id('act_references', "{$key}:{$target}"), 'from_act_id' => $id, 'target_citation' => $target, 'location' => 'Fussnoten', 'reference_count' => $count, 'position' => $n]);
        }

        // Fassungen des Verzeichnisses und Textfassungen zusammenführen (gleiche Seite der Publikation)
        $rows = [];
        $byUrl = [];
        foreach ($versions as $i => $version) {
            $row = Felder::toRow('act_versions', $version, ['kuenftig', 'text_key', 'text_nachtrag', 'quelle', 'url', 'inkraft', 'in_kraft_bis']);
            // Fedlex: «in Kraft» gilt je Fassung; ZH-Lex: «in Kraft» gilt für den Erlass, die Fassung ab Veröffentlichung
            $from = Felder::isoDate((string) ($version[$federal ? 'inkraft' : 'veroeffentlicht'] ?? ''));
            $until = Felder::isoDate((string) ($version['in_kraft_bis'] ?? ''));
            $row += ['source_url' => $version['url'] ?? null, 'valid_from' => $from, 'valid_until' => $from !== null && $until !== null && $until < $from ? null : $until];
            $extra = ['verzeichnis' => $i, 'quelle' => $version['quelle'] ?? null, ...Felder::json($row['extra'])];
            if (Felder::displayDate($from) !== ($version['inkraft'] ?? null)) {
                $extra['inkraft'] = $version['inkraft'] ?? null;
            }
            if ($row['valid_until'] !== $until) {
                $extra['in_kraft_bis'] = $version['in_kraft_bis'];
            }
            $row['extra'] = $extra;
            $rows[] = $row;
            if (isset($version['url'])) {
                $byUrl[$version['url']] ??= $i;
            }
        }
        $files = ($text['fassungen'] ?? []) !== [] ? Quelle::texts((string) $text['key']) : null;
        foreach ($text['fassungen'] ?? [] as $i => $f) {
            $target = $byUrl[$f['seite'] ?? ''] ?? null;
            if ($target === null || isset($rows[$target]['supplement_number'])) {
                $rows[] = ['label' => $federal ? 'Stand '.$f['veroeffentlicht'] : 'Nachtrag '.$f['nachtrag'], 'valid_from' => Felder::isoDate((string) $f['veroeffentlicht']), 'source_url' => $f['seite'] ?? null, 'extra' => []];
                $target = count($rows) - 1;
            }
            $file = $files['fassungen'][(string) $f['nachtrag']] ?? throw new RuntimeException("Text {$key}/{$f['nachtrag']} fehlt.");
            $rows[$target] = [...$rows[$target],
                'supplement_number' => (string) $f['nachtrag'], 'page_count' => $f['seiten'] ?? null, 'paragraph_count' => $f['absaetze'], 'footnote_count' => $f['fussnoten'],
                'file_sha256' => $f['pdf_sha256'] ?? $f['html_sha256'] ?? null, 'file_type' => isset($f['pdf_sha256']) ? 'PDF' : 'HTML', 'text_markdown' => $file['text'],
            ];
            $rows[$target]['extra']['text'] = ['position' => $i, 'kopf' => $file['kopf'], ...array_diff_key($f, array_flip(['nachtrag', 'seiten', 'absaetze', 'fussnoten', 'pdf_sha256', 'html_sha256', 'delta']))];
        }
        $byNumber = [];
        foreach ($rows as $i => $row) {
            $versionId = self::id('act_versions', "{$key}:{$i}");
            if (isset($row['supplement_number'])) {
                $byNumber[$row['supplement_number']] = $versionId;
            }
            $this->add('act_versions', ['id' => $versionId, 'legal_act_id' => $id, 'position' => $i, ...$row,
                'status' => ($row['valid_until'] ?? null) !== null && $row['valid_until'] <= $this->today ? 'superseded' : 'current',
                'extra' => json_encode((object) $row['extra'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]);
        }
        foreach ($files['unterschiede'] ?? [] as $difference) {
            if (isset($byNumber[$difference['alt']], $byNumber[$difference['neu']])) {
                $this->add('act_version_differences', [
                    'id' => self::id('act_version_differences', "{$key}:{$difference['alt']}:{$difference['neu']}"),
                    'old_version_id' => $byNumber[$difference['alt']], 'new_version_id' => $byNumber[$difference['neu']],
                    'changes' => json_encode($difference['aenderungen'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'summary' => json_encode($difference['zusammenfassung'], JSON_THROW_ON_ERROR),
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $content
     */
    private function hierarchies(array $data, array $content): void
    {
        $source = [];
        foreach (self::records($content, 'norm_hierarchies') as $h) {
            $source[$h['hierarchy_key']] = $h;
        }
        $titles = [];
        foreach (self::records($data, 'hierarchien') as $i => $h) {
            $key = $h['id'];
            $titles += array_filter(array_column($h['fehlende_erlasse'], 'titel', 'ziel'));
            $id = self::id('norm_hierarchies', $key);
            $this->add('norm_hierarchies', ['id' => $id, 'position' => $i, 'content_status' => 'published', 'published_at' => now(),
                ...Felder::toRow('norm_hierarchies', $h, ['knoten', 'kanten', 'vorschlaege', 'fehlende_erlasse'])]);
            $patterns = array_column($source[$key]['nodes'] ?? [], null, 'node_key');
            foreach ($h['knoten'] as $n => $node) {
                $nodeId = self::id('hierarchy_nodes', "{$key}/{$node['id']}");
                $citation = self::firstCitation((string) $node['fundstelle']);
                $this->add('hierarchy_nodes', ['id' => $nodeId, 'norm_hierarchy_id' => $id, 'position' => $n,
                    'legal_act_id' => $citation !== null ? $this->act[self::actKey($citation)] ?? null : null,
                    'match_pattern' => $patterns[$node['id']]['match_pattern'] ?? null, 'exclusion_pattern' => $patterns[$node['id']]['exclusion_pattern'] ?? null,
                    ...Felder::toRow('hierarchy_nodes', $node, ['ls', 'text', 'versionen', 'themen', 'liste', 'beispiele'])]
                    + ['level_index' => 0]);
                foreach ($node['liste'] ?? [] as $l => $link) {
                    $this->add('hierarchy_node_links', ['id' => self::id('hierarchy_node_links', "{$nodeId}:{$l}"), 'hierarchy_node_id' => $nodeId, 'position' => $l, ...Felder::toRow('hierarchy_node_links', $link)]);
                }
            }
            foreach ($source[$key]['edges'] ?? [] as $n => $edge) {
                $this->edge($key, $id, $n, $edge, $h['kanten'][$n] ?? throw new RuntimeException("Verbindung {$n} in «{$key}» fehlt."));
            }
        }
        // Titel von Erlassen, auf die verwiesen wird, die aber noch nicht erfasst sind
        $this->add('reference_data', ['data_key' => 'erlasstitel', 'value' => json_encode((object) $titles, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }

    /**
     * @param  array<string, mixed>  $edge
     * @param  array<string, mixed>  $shown
     */
    private function edge(string $hierarchy, string $hierarchyId, int $position, array $edge, array $shown): void
    {
        if ($edge['from_node_key'] !== $shown['von'] || $edge['to_node_key'] !== $shown['nach']) {
            throw new RuntimeException("Verbindungen in «{$hierarchy}» stehen in anderer Reihenfolge.");
        }
        $id = self::id('hierarchy_edges', "{$hierarchy}/{$edge['from_node_key']}/{$edge['to_node_key']}");
        $machine = $shown['maschinell']['art'] ?? null;
        $this->add('hierarchy_edges', [
            'id' => $id, 'norm_hierarchy_id' => $hierarchyId, 'position' => $position, 'relation' => $shown['art'], 'relation_type' => $edge['relation_type'],
            'from_node_id' => self::id('hierarchy_nodes', "{$hierarchy}/{$edge['from_node_key']}"), 'to_node_id' => self::id('hierarchy_nodes', "{$hierarchy}/{$edge['to_node_key']}"),
            'reference_count' => $shown['verweise'] ?? null, 'machine_relation' => $machine,
            'status' => match ($shown['status']) {
                'bestaetigt' => 'confirmed', 'nur_hand' => 'manual', default => 'municipal_or_without_text',
            },
            // Beleg aus dem Titel des kommunalen Dokuments (ohne Erlass mit Text)
            'extra' => json_encode((object) (($shown['beleg']['stelle'] ?? null) === 'Titel' ? ['beleg' => $shown['beleg']] : []), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
        foreach ($edge['evidences'] ?? [] as $n => $evidence) {
            $act = $this->act[self::actKey((string) $evidence['citation'])] ?? null;
            if ($act === null) {
                continue;
            }
            $this->add('hierarchy_edge_evidences', ['id' => self::id('hierarchy_edge_evidences', "{$id}:{$n}"), 'hierarchy_edge_id' => $id, 'legal_act_id' => $act,
                'location' => $evidence['location'], 'side' => $evidence['side'] ?? 'from', 'position' => $n]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $content
     */
    private function catalogue(array $data, array $content): void
    {
        $source = array_column(self::records($content, 'mandatory_documents'), null, 'document_key');
        foreach (self::records($data, 'pflichtkatalog.kategorien') as $category) {
            $categoryId = self::id('mandatory_document_categories', (string) $category['nr']);
            $this->add('mandatory_document_categories', ['id' => $categoryId, 'number' => $category['nr'], 'title' => $category['titel']]);
            foreach ($category['eintraege'] as $i => $entry) {
                $row = Felder::toRow('mandatory_documents', $entry);
                $row += array_filter(array_intersect_key($source[$entry['id']] ?? [], ['match_pattern' => 1, 'uncertain_pattern' => 1, 'exclusion_pattern' => 1, 'remark' => 1]));
                $this->add('mandatory_documents', ['id' => self::id('mandatory_documents', $entry['id']), 'category_id' => $categoryId, 'position' => $i, 'content_status' => 'published', 'published_at' => now(), ...$row]);
            }
        }
        foreach (Ergaenzung::rows(collect($this->rows['mandatory_document_categories'])->pluck('id', 'number')) as $row) {
            $this->add('mandatory_documents', $row);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $content
     */
    private function guides(array $data, array $content): void
    {
        $source = array_column(self::records($content, 'parent_guide_topics'), null, 'topic_key');
        $position = 0;
        foreach (['elternwegweiser' => 'parents', 'praxisthemen' => 'school_leaders'] as $list => $audience) {
            foreach (self::records($data, $list) as $topic) {
                $key = ($audience === 'school_leaders' ? 'praxis-' : '').$topic['id'];
                $spec = $source[$key] ?? throw new RuntimeException("Thema «{$key}» fehlt in den Inhalten.");
                $id = self::id('parent_guide_topics', $key);
                $this->add('parent_guide_topics', ['id' => $id, 'topic_key' => $key, 'audience' => $audience, 'position' => $position++, 'content_status' => 'published', 'published_at' => now(),
                    'match_pattern' => $spec['match_pattern'] ?? null, 'exclusion_pattern' => $spec['exclusion_pattern'] ?? null,
                    ...Felder::toRow('parent_guide_topics', $topic, ['id', 'stellen', 'themen', 'dokumente', 'hinweise'])]);
                foreach ($topic['themen'] as $n => $hierarchy) {
                    $this->add('parent_guide_topic_hierarchies', ['parent_guide_topic_id' => $id, 'norm_hierarchy_id' => self::id('norm_hierarchies', $hierarchy), 'position' => $n]);
                }
                foreach ($spec['provisions'] ?? [] as $n => $provision) {
                    $act = $this->act[self::actKey($provision['citation'])] ?? null;
                    if ($act !== null) {
                        $this->add('parent_guide_provisions', ['id' => self::id('parent_guide_provisions', "{$key}:{$n}"), 'parent_guide_topic_id' => $id, 'legal_act_id' => $act, 'location' => $provision['location'], 'position' => $n]);
                    }
                }
                foreach ($topic['hinweise'] ?? [] as $n => $note) {
                    $row = Felder::toRow('guide_topic_notes', $note);
                    if ($row['extra'] !== '{}') {
                        throw new RuntimeException("Hinweis in «{$key}» hat unbekannte Angaben: {$row['extra']}");
                    }
                    unset($row['extra']);
                    $this->add('guide_topic_notes', ['id' => self::id('guide_topic_notes', "{$key}:{$n}"), 'parent_guide_topic_id' => $id, 'position' => $n, 'retrieved_at' => $spec['notes'][$n]['retrieved_at'] ?? null, ...$row]);
                }
            }
        }
    }

    /** @param  array<string, mixed>  $data */
    private function matrix(array $data): void
    {
        foreach (self::records($data, 'matrix.zeilen') as $i => $line) {
            if ($line['pflicht'] ?? false) {
                continue;   // Zeilen des Pflichtkatalogs werden berechnet (App\Fachlogik\Pflichtabgleich)
            }
            $rowId = self::id('matrix_rows', $line['key']);
            $row = Felder::toRow('matrix_rows', $line);
            unset($row['extra']);
            $this->add('matrix_rows', ['id' => $rowId, 'position' => $i, ...$row]);
            /** @var array<string, array<string, mixed>> $cells */
            $cells = data_get($data, ['matrix', 'zellen', $line['key']], []);
            foreach ($cells as $publisher => $cell) {
                $cellId = self::id('matrix_cells', "{$line['key']}:{$publisher}");
                $this->add('matrix_cells', ['id' => $cellId, 'matrix_row_id' => $rowId, 'publisher_id' => self::id('publishers', $publisher),
                    'status' => Felder::LISTEN['zelle'][$cell['status']], 'notes' => Felder::pgArray($cell['hinweise'])]);
                $used = [];
                foreach ($cell['docs'] as $n => $doc) {
                    $match = array_find($this->documents[$publisher], fn (array $d): bool => $d['titel'] === $doc['titel'] && $d['url'] === $doc['url'] && ! isset($used[$d['id']]));
                    if ($match === null) {
                        throw new RuntimeException("Dokument «{$doc['titel']}» in Zelle {$line['key']}/{$publisher} nicht gefunden.");
                    }
                    $used[$match['id']] = true;
                    $this->add('matrix_cell_acts', ['matrix_cell_id' => $cellId, 'legal_act_id' => $match['id'], 'position' => $n]);
                }
            }
        }
    }

    /** @param  array<string, mixed>  $data */
    private function reference(array $data): void
    {
        /** @var array<string, mixed> $law */
        $law = $data['rechtsgrundlagen'];
        /** @var array<string, mixed> $catalogue */
        $catalogue = $data['pflichtkatalog'];
        foreach ([
            'stand' => ['stand' => $data['stand'], 'quelle_sg' => $data['quelle_sg'], 'texte' => data_get($data, 'texte.stand'), 'monitoring_hinweis' => data_get($data, 'monitoring.hinweis')],
            'bezirke' => $data['bezirke'], 'leitfaden' => $data['leitfaden'], 'arten' => $data['arten'], 'gemeindearten' => $data['gemeindearten'],
            'schulstufen' => $data['schulstufen'], 'gemeindeamt_eckwerte' => $data['gemeindeamt_eckwerte'],
            'rechtsgrundlagen' => array_diff_key($law, array_flip(['eintraege', 'sachbereiche', 'quellenkatalog', 'quellenklassen'])),
            'pflichtkatalog' => array_diff_key($catalogue, ['kategorien' => 1]),
            'standorte' => ['meta' => data_get($data, 'standorte.meta'), 'meta_anlagen' => data_get($data, 'standorte.meta_anlagen'), 'zuordnung' => data_get($data, 'standorte.zuordnung')],
            'schultraegerkarte' => data_get($data, 'standorte.schultraegerkarte'),
        ] as $key => $value) {
            $this->add('reference_data', ['data_key' => $key, 'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR)]);
        }
    }

    /** Erste Fundstelle, z. B. «LS 412.100 / 412.101» → «LS 412.100»; null bei «kommunal» usw. */
    public static function firstCitation(string $citation): ?string
    {
        return preg_match('/^(LS|SR) (\d[\d.]*)/', $citation, $m) === 1 ? "{$m[1]} {$m[2]}" : null;
    }

    /** Schlüssel eines Erlasses, z. B. «LS 412.100» → «412.100», «SR 101» → «sr-101» (wie die Adressen des Prototyps). */
    public static function actKey(string $citation): string
    {
        return str_starts_with($citation, 'SR ') ? 'sr-'.substr($citation, 3) : (string) preg_replace('/^LS /', '', $citation);
    }
}
