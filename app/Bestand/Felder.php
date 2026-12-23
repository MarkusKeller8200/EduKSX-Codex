<?php

namespace App\Bestand;

/**
 * Zuordnung der Anzeigefelder (deutsche Schlüssel wie im Prototyp) zu den Spalten der Datenbank, in beide Richtungen.
 * Was sich nicht verlustfrei in eine Spalte schreiben lässt oder keine hat, steht in `extra`.
 *
 * Arten: s Text, i Zahl, f Kommazahl, b Ja/Nein, d Datum (TT.MM.JJJJ), a Textliste, j JSON, sonst Name einer Liste in LISTEN.
 */
final class Felder
{
    /** Bezeichnungen der Anzeige → Werte der Datenbank */
    public const LISTEN = [
        'art' => [
            'gemeindeerlass' => 'municipal_act', 'behoerdenerlass' => 'authority_act', 'vertrag' => 'contract', 'raumplan' => 'zoning_plan',
            'nicht_rechtsetzend' => 'non_legislative', 'nicht_sr' => 'not_in_collection', 'unklar' => 'unclear',
        ],
        'doktyp' => ['A' => 'A', 'A/B' => 'A/B', 'B' => 'B', 'C' => 'C', '–' => 'none', '?' => 'unclear'],
        'erfassung' => ['offen' => 'open', 'erfasst' => 'captured', 'geprüft' => 'verified'],
        'sgtyp' => [
            'Volksschulgemeinde' => 'unified_school', 'Primarschulgemeinde' => 'primary_school',
            'Sekundarschulgemeinde' => 'secondary_school', 'Zweckverband' => 'association',
        ],
        'fassung' => ['aktuell' => 'current', 'Entwurf' => 'draft', 'aufgehoben' => 'repealed', 'ersetzt' => 'superseded'],
        'zelle' => ['ja' => 'yes', 'unsicher' => 'uncertain', 'nein' => 'no', 'nicht anwendbar' => 'not_applicable'],
        'pruefung' => ['ja' => 'yes', 'nein' => 'no', 'unsicher' => 'uncertain', 'info' => 'info'],
        'prioritaet' => ['hoch' => 'high', 'mittel' => 'medium', 'tief' => 'low'],
        'verwaltung' => [
            'Schulverwaltung' => 'administration', 'Sekretariat' => 'secretariat', 'Gemeindeverwaltung' => 'municipal_office',
            'Schulhaus' => 'school_building', 'Kontaktperson' => 'contact_person',
        ],
        'anlage' => [
            'Volksschule' => 'school_building', 'Kindergarten' => 'kindergarten', 'Sonderschule' => 'special_school',
            'Sekundarstufe II / Tertiär' => 'upper_secondary', 'Privatschule' => 'private_school',
        ],
    ];

    /** @var array<string, array<string, array{string, string}>> */
    public const TABELLEN = [
        'municipalities' => [
            'gemeinde' => ['name', 's'], 'bezirk' => ['district', 's'], 'website' => ['website_url', 's'], 'cms' => ['cms', 's'],
            'rechtssammlung_url' => ['legal_collection_url', 's'], 'status' => ['capture_status', 'erfassung'],
            'website_quelle' => ['website_source', 's'], 'kuerzel' => ['municipality_kind', 's'], 'einheit_sicher' => ['is_unified_confirmed', 'b'],
            'einheit_quelle' => ['municipality_kind_source', 's'], 'bfs' => ['bfs_number', 'i'], 'links' => ['links', 'j'],
        ],
        'school_communities' => [
            'typ' => ['community_type', 'sgtyp'], 'name' => ['name', 's'], 'kurz' => ['short_name', 's'], 'bezirk' => ['district', 's'],
            'sitz' => ['seat', 's'], 'art' => ['community_kind', 's'], 'stufe' => ['school_level', 's'],
            'mitglieder_sicher' => ['is_membership_confirmed', 'b'], 'mitglieder_quelle' => ['source', 's'], 'vsa_nr' => ['vsa_code', 's'],
            'traeger_codes' => ['provider_codes', 'a'], 'schulgebiet' => ['school_area_text', 's'], 'links' => ['links', 'j'],
        ],
        'publishers' => [
            'id' => ['publisher_key', 's'], 'name' => ['name', 's'], 'kurz' => ['short_name', 's'], 'typ' => ['publisher_type', 's'],
            'bezirk' => ['district', 's'], 'sitz' => ['seat', 's'], 'website' => ['website_url', 's'], 'rs_url' => ['legal_collection_url', 's'],
            'menu_pfad' => ['menu_path', 'a'], 'weitere_einstiege' => ['other_entries', 'a'], 'struktur' => ['structure_note', 's'],
            'nummerierung' => ['numbering_note', 's'], 'einbettbar' => ['is_embeddable', 'b'], 'pdf_vorschau' => ['has_pdf_preview', 'b'],
            'theme' => ['appearance', 'j'], 'stand' => ['captured_on', 'd'],
        ],
        'legal_acts' => [
            'vid' => ['act_key', 's'], 'titel' => ['title', 's'], 'original_titel' => ['original_title', 's'], 'nummer' => ['order_number', 's'],
            'art' => ['act_type', 'art'], 'typ' => ['document_class', 'doktyp'],
        ],
        'act_versions' => [
            'version' => ['label', 's'], 'veroeffentlicht' => ['published_on', 'd'], 'gueltig_seit' => ['valid_from', 'd'],
            'erfasst' => ['captured_on', 'd'], 'url' => ['file_url', 's'], 'quelle' => ['source_url', 's'], 'status' => ['status', 'fassung'],
        ],
        'legal_bases' => [
            'nr' => ['number', 'i'], 'titel' => ['title', 's'], 'fundstelle' => ['citation', 's'], 'stelle' => ['location', 's'],
            'relevanz' => ['relevance', 's'], 'quelle' => ['source', 's'], 'quelle_generisch' => ['is_generic_source', 'b'], 'geprueft' => ['is_verified', 'b'],
        ],
        'publication_sources' => [
            'ebene' => ['level', 's'], 'name' => ['name', 's'], 'herausgeber' => ['publisher_name', 's'], 'inhalt' => ['content', 's'],
            'url' => ['url', 's'], 'prioritaet' => ['priority', 'prioritaet'], 'versionierung' => ['versioning', 's'], 'verbindlichkeit' => ['bindingness', 's'],
        ],
        'norm_hierarchies' => [
            'id' => ['hierarchy_key', 's'], 'titel' => ['title', 's'], 'kurz' => ['short_title', 's'], 'gruppe' => ['hierarchy_group', 's'],
            'ebenen' => ['levels', 'a'], 'hinweis' => ['note', 's'],
        ],
        'hierarchy_nodes' => [
            'id' => ['node_key', 's'], 'ebene' => ['level_index', 'i'], 'titel' => ['title', 's'], 'art' => ['act_kind', 's'],
            'url' => ['external_url', 's'], 'hinweis' => ['note', 's'], 'fundstelle' => ['citation', 's'],
        ],
        'hierarchy_node_links' => ['titel' => ['title', 's'], 'url' => ['url', 's'], 'hinweis' => ['note', 's']],
        'mandatory_documents' => [
            'id' => ['document_key', 's'], 'dokument' => ['document', 's'], 'stufe' => ['obligation', 's'], 'aufnahme' => ['intake', 's'],
            'typ' => ['document_class', 'doktyp'], 'quelle' => ['source', 's'], 'quelle_url' => ['source_url', 's'], 'muster' => ['match_pattern', 's'],
            'muster_unsicher' => ['uncertain_pattern', 's'], 'ohne' => ['exclusion_pattern', 's'], 'bemerkung' => ['remark', 's'],
        ],
        'parent_guide_topics' => ['titel' => ['title', 's'], 'fragen' => ['questions', 'a']],
        'guide_topic_notes' => [
            'titel' => ['title', 's'], 'herausgeber' => ['publisher_name', 's'], 'url' => ['url', 's'], 'text' => ['note', 's'],
        ],
        'collection_analyses' => [
            'version' => ['analysis_number', 'i'], 'datum' => ['analysed_on', 'd'], 'art' => ['analysis_type', 's'], 'bemerkung' => ['remark', 's'],
            'dokumente' => ['document_count', 'i'], 'rubriken' => ['section_count', 'i'],
        ],
        'matrix_rows' => [
            'key' => ['row_key', 's'], 'menu' => ['menu', 's'], 'unter' => ['submenu', 's'], 'dok' => ['document', 's'], 'sammel' => ['is_collective', 'b'],
        ],
        'school_sites' => [
            'id' => ['site_key', 's'], 'vsa_nr' => ['vsa_code', 's'], 'stufe' => ['school_level', 's'], 'telefon' => ['phone', 's'], 'email' => ['email', 's'],
            'person_entfernt' => ['personal_data_removed', 'b'], 'lat' => ['latitude', 'f'], 'lon' => ['longitude', 'f'],
            'bfs_nr' => ['bfs_number', 'i'], 'schulkreis' => ['school_district', 's'], 'behoerde' => ['authority_name', 's'],
            'traeger_hergeleitet' => ['is_provider_derived', 'b'],
        ],
    ];

    /**
     * Angaben der Anzeige in Spalten und `extra` aufteilen. `$handled`: Schlüssel, die der Aufrufer selbst speichert.
     *
     * @param  array<string, mixed>  $record
     * @param  list<string>  $handled
     * @param  array<string, array{string, string}>  $more
     * @return array<string, mixed>
     */
    public static function toRow(string $table, array $record, array $handled = [], array $more = []): array
    {
        $fields = [...self::TABELLEN[$table] ?? [], ...$more];
        $row = [];
        $extra = [];
        foreach ($record as $key => $value) {
            if (in_array($key, $handled, true) || self::empty($value)) {
                continue;
            }
            if (isset($fields[$key])) {
                [$column, $type] = $fields[$key];
                $stored = self::toColumn($type, $value);
                if ($stored !== null && self::fromColumn($type, $stored) === $value) {
                    $row[$column] = $stored;

                    continue;
                }
            }
            $extra[$key] = $value;
        }
        $row['extra'] = json_encode((object) $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $row;
    }

    /**
     * Zeile der Datenbank in Angaben der Anzeige; `extra` gilt vor den Spalten.
     *
     * @param  array<string, array{string, string}>  $more
     * @return array<string, mixed>
     */
    public static function toDisplay(string $table, object $row, array $more = []): array
    {
        $values = (array) $row;
        $out = [];
        foreach ([...self::TABELLEN[$table] ?? [], ...$more] as $key => [$column, $type]) {
            $out[$key] = array_key_exists($column, $values) ? self::fromColumn($type, $values[$column]) : null;
        }

        return [...$out, ...self::json($values['extra'] ?? null)];
    }

    /** @return array<string, mixed> */
    public static function json(mixed $value): array
    {
        $data = is_string($value) ? json_decode($value, true) : $value;

        return is_array($data) ? $data : [];
    }

    public static function toColumn(string $type, mixed $value): mixed
    {
        return match ($type) {
            's', 'i' => is_scalar($value) ? $value : null,
            'f' => is_numeric($value) ? (float) $value : null,
            'b' => (bool) $value,
            'd' => is_string($value) ? self::isoDate($value) : null,
            'a' => is_array($value) ? self::pgArray($value) : null,
            'j' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            default => is_string($value) ? (self::LISTEN[$type][$value] ?? null) : null,
        };
    }

    public static function fromColumn(string $type, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            's' => is_scalar($value) ? (string) $value : null,
            'i' => is_numeric($value) ? (int) $value : null,
            'f' => is_numeric($value) ? (float) $value : null,
            'b' => (bool) $value,
            'd' => is_string($value) ? self::displayDate($value) : null,
            'a' => is_string($value) ? self::phpArray($value) : null,
            'j' => is_string($value) ? json_decode($value, true) : $value,
            default => ($found = array_search($value, self::LISTEN[$type] ?? [], true)) === false ? null : $found,
        };
    }

    public static function isoDate(string $date): ?string
    {
        return preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $date, $m) === 1 && checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? "{$m[3]}-{$m[2]}-{$m[1]}" : null;
    }

    public static function displayDate(?string $date): ?string
    {
        return $date !== null && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $m) === 1 ? "{$m[3]}.{$m[2]}.{$m[1]}" : null;
    }

    /** @param  array<array-key, mixed>  $values */
    public static function pgArray(array $values): string
    {
        return '{'.implode(',', array_map(fn (mixed $v): string => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], is_scalar($v) ? (string) $v : '').'"', $values)).'}';
    }

    /** @return list<string> */
    public static function phpArray(string $value): array
    {
        $out = [];
        $inner = substr($value, 1, -1);
        preg_match_all('/"((?:[^"\\\\]|\\\\.)*)"|([^,"]+)/su', $inner, $found, PREG_SET_ORDER);
        foreach ($found as $m) {
            $out[] = $m[2] ?? (string) preg_replace('/\\\\(.)/su', '$1', $m[1] ?? '');
        }

        return $out;
    }

    private static function empty(mixed $value): bool
    {
        return $value === null || $value === false || $value === [] || $value === '';
    }
}
