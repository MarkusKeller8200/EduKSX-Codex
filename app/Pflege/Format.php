<?php

namespace App\Pflege;

/**
 * Importformat der redaktionellen Inhalte (Pflichtenheft 3.7, CDX-F-21/22): Listen des Inhaltspakets, Felder und Blätter der
 * Excel- bzw. CSV-Vorlage. Dieselben Namen wie die Spalten der Datenbank.
 */
final class Format
{
    public const VERSION = '1.0';

    /** Liste im Paket → Inhaltsart, Schlüsselfeld, Tabelle, Bezeichnung */
    public const TYPES = [
        'norm_hierarchies' => ['type' => 'norm_hierarchy', 'key' => 'hierarchy_key', 'label' => 'Normenhierarchien'],
        'parent_guide_topics' => ['type' => 'parent_guide_topic', 'key' => 'topic_key', 'label' => 'Elternwegweiser und Praxisthemen'],
        'mandatory_documents' => ['type' => 'mandatory_document', 'key' => 'document_key', 'label' => 'Pflichtkatalog'],
        'legal_bases' => ['type' => 'legal_basis', 'key' => 'number', 'label' => 'Rechtsgrundlagen'],
        'template_entries' => ['type' => 'template_entry', 'key' => 'entry_key', 'label' => 'Mustersystematik'],
    ];

    /** Felder je Liste; i = ganze Zahl, a = Textliste, Name = Unterliste, sonst Text */
    public const FIELDS = [
        'norm_hierarchies' => [
            'hierarchy_key' => 's', 'title' => 's', 'short_title' => 's', 'hierarchy_group' => 's', 'levels' => 'a', 'note' => 's', 'position' => 'i',
            'nodes' => 'nodes', 'edges' => 'edges',
        ],
        'nodes' => [
            'node_key' => 's', 'level_index' => 'i', 'citation' => 's', 'title' => 's', 'act_kind' => 's', 'note' => 's', 'external_url' => 's',
            'match_pattern' => 's', 'exclusion_pattern' => 's', 'position' => 'i', 'links' => 'links',
        ],
        'links' => ['title' => 's', 'url' => 's', 'note' => 's'],
        'edges' => ['from_node_key' => 's', 'to_node_key' => 's', 'relation' => 's', 'relation_type' => 's', 'evidences' => 'evidences'],
        'evidences' => ['citation' => 's', 'location' => 's', 'side' => 's'],
        'parent_guide_topics' => [
            'topic_key' => 's', 'title' => 's', 'audience' => 's', 'questions' => 'a', 'position' => 'i', 'hierarchy_keys' => 'a',
            'provisions' => 'provisions', 'notes' => 'notes', 'match_pattern' => 's', 'exclusion_pattern' => 's',
        ],
        'provisions' => ['citation' => 's', 'location' => 's'],
        'notes' => ['title' => 's', 'publisher_name' => 's', 'url' => 's', 'note' => 's', 'retrieved_at' => 's'],
        'mandatory_documents' => [
            'document_key' => 's', 'category_number' => 'i', 'category_title' => 's', 'document' => 's', 'obligation' => 's', 'intake' => 's',
            'document_class' => 's', 'source' => 's', 'source_url' => 's', 'match_pattern' => 's', 'uncertain_pattern' => 's', 'exclusion_pattern' => 's', 'remark' => 's',
        ],
        'legal_bases' => [
            'number' => 'i', 'legal_area_number' => 'i', 'citation' => 's', 'title' => 's', 'location' => 's', 'relevance' => 's', 'source_url' => 's',
        ],
        'template_entries' => [
            'entry_key' => 's', 'number' => 's', 'title' => 's', 'area_number' => 'i', 'area_title' => 's', 'act_type' => 's', 'document_class' => 's', 'document_key' => 's',
            'match_pattern' => 's', 'exclusion_pattern' => 's', 'remark' => 's', 'position' => 'i',
        ],
    ];

    /** Angaben zur Lieferung bzw. vom Server berechnet: erlaubt, aber kein Teil des Vergleichs */
    public const IGNORED = ['research_note', 'researched_at', 'status', 'reference_count', 'machine_relation', 'excerpt', 'id', 'document_ids', 'content_status'];

    public const RELATION_TYPES = [
        'basis' => 'Grundlage', 'implementation' => 'Vollzug', 'subsidiary' => 'subsidiär', 'reference' => 'verweist auf',
        'not_applicable' => 'nicht direkt anwendbar', 'suggestion' => 'Vorschlag',
    ];

    public const ACT_TYPES = ['municipal_act' => 'Gemeindeerlass', 'authority_act' => 'Behördenerlass', 'contract' => 'Vertrag', 'zoning_plan' => 'Raumplan', 'non_legislative' => 'nicht rechtsetzend'];

    public const DOCUMENT_CLASSES = ['A', 'A/B', 'B', 'C', 'none', 'unclear'];

    /** Blätter der Excel-Datei bzw. CSV-Dateien mit ihren Spalten */
    public const SHEETS = [
        'info' => ['format_version', 'research_note', 'sources', 'researched_at'],
        'hierarchien' => ['hierarchy_key', 'title', 'short_title', 'hierarchy_group', 'position', 'levels', 'note'],
        'knoten' => ['hierarchy_key', 'node_key', 'level_index', 'citation', 'title', 'act_kind', 'note', 'external_url', 'match_pattern', 'exclusion_pattern', 'position'],
        'beschluesse' => ['hierarchy_key', 'node_key', 'title', 'url', 'note'],
        'verbindungen' => ['hierarchy_key', 'from_node_key', 'to_node_key', 'relation', 'relation_type'],
        'belege' => ['hierarchy_key', 'from_node_key', 'to_node_key', 'citation', 'location', 'side'],
        'elternthemen' => ['topic_key', 'title', 'audience', 'position', 'questions', 'hierarchy_keys', 'match_pattern', 'exclusion_pattern'],
        'elternstellen' => ['topic_key', 'citation', 'location'],
        'hinweise' => ['topic_key', 'title', 'publisher_name', 'url', 'note', 'retrieved_at'],
        'pflichtdokumente' => ['document_key', 'category_number', 'category_title', 'document', 'obligation', 'intake', 'document_class', 'source', 'source_url', 'match_pattern', 'uncertain_pattern', 'exclusion_pattern', 'remark'],
        'rechtsgrundlagen' => ['number', 'legal_area_number', 'citation', 'title', 'location', 'relevance', 'source_url'],
        'muster' => ['entry_key', 'number', 'title', 'area_number', 'area_title', 'act_type', 'document_class', 'document_key', 'match_pattern', 'exclusion_pattern', 'remark', 'position'],
        'loeschen' => ['content_type', 'content_key'],
    ];

    /**
     * Eintrag vereinheitlichen: nur bekannte Felder in fester Reihenfolge, ohne leere Werte. So lassen sich zwei Stände
     * vergleichen, und dieselbe Lieferung ergibt beim zweiten Mal keine Änderung (CDX-NF-07).
     *
     * @param  array<array-key, mixed>  $entry
     * @return array<string, mixed>
     */
    public static function canonical(string $list, array $entry): array
    {
        $out = [];
        foreach (self::FIELDS[$list] as $field => $type) {
            $value = $entry[$field] ?? null;
            $value = match ($type) {
                's' => is_scalar($value) ? trim(str_replace("\r\n", "\n", (string) $value)) : null,
                'i' => is_numeric($value) ? (int) $value : null,
                'a' => is_array($value) ? array_values(array_filter(array_map(fn (mixed $v): string => is_scalar($v) ? trim((string) $v) : '', $value), fn (string $v): bool => $v !== '')) : null,
                default => is_array($value) ? array_map(fn (mixed $v): array => self::canonical($type, is_array($v) ? $v : []), array_values($value)) : null,
            };
            if ($value !== null && $value !== '' && $value !== []) {
                $out[$field] = $value;
            }
        }

        return $out;
    }

    /**
     * Unbekannte Felder eines Eintrags, auch in Unterlisten.
     *
     * @param  array<array-key, mixed>  $entry
     * @return list<string>
     */
    public static function unknown(string $list, array $entry): array
    {
        $out = [];
        foreach ($entry as $field => $value) {
            $type = self::FIELDS[$list][$field] ?? null;
            if ($type === null) {
                if (! in_array($field, self::IGNORED, true)) {
                    $out[] = (string) $field;
                }
            } elseif (isset(self::FIELDS[$type]) && is_array($value)) {
                foreach ($value as $child) {
                    foreach (is_array($child) ? self::unknown($type, $child) : [] as $name) {
                        $out[] = "{$field}.{$name}";
                    }
                }
            }
        }

        return array_values(array_unique($out));
    }

    /** Liste im Paket zu einer Inhaltsart der Datenbank. */
    public static function listOf(string $contentType): string
    {
        return (string) array_find_key(self::TYPES, fn (array $t): bool => $t['type'] === $contentType);
    }
}
