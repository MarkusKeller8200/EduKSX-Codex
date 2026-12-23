-- Ergänzungen der Umsetzung zu codex.sql (#20), Begründung in docs/ENTSCHEIDE-UMSETZUNG.md

-- Angaben der Übernahme ohne eigene Spalte (Anzeige, Herkunft); Schlüssel wie im Prototyp
DO $$
DECLARE t text;
BEGIN
    FOREACH t IN ARRAY ARRAY['municipalities','school_communities','school_sites','publishers','legal_acts','act_versions',
        'legal_bases','publication_sources','norm_hierarchies','hierarchy_nodes','hierarchy_node_links','hierarchy_edges',
        'mandatory_documents','parent_guide_topics','matrix_cells','collection_analyses'] LOOP
        EXECUTE format('ALTER TABLE %I ADD COLUMN extra jsonb NOT NULL DEFAULT ''{}''', t);
        EXECUTE format('COMMENT ON COLUMN %I.extra IS %L', t, 'Weitere Angaben – Anzeige und Herkunft aus der Übernahme, ohne eigene Spalte');
    END LOOP;
    FOREACH t IN ARRAY ARRAY['municipalities','school_communities','school_sites','publishers','legal_acts','act_versions','matrix_cell_acts',
        'school_community_members','act_references'] LOOP
        EXECUTE format('ALTER TABLE %I ADD COLUMN position integer NOT NULL DEFAULT 0', t);
        EXECUTE format('COMMENT ON COLUMN %I.position IS %L', t, 'Reihenfolge – Anzeige');
    END LOOP;
END $$;

-- Mehrere Anforderungen des Leitfadens stehen unter derselben Ziffer
ALTER TABLE guideline_rules DROP CONSTRAINT guideline_rules_clause_key;
ALTER TABLE guideline_rules ADD COLUMN position integer NOT NULL DEFAULT 0;
ALTER TABLE guideline_rules ADD CONSTRAINT guideline_rules_clause_title_key UNIQUE (clause, title);
COMMENT ON COLUMN guideline_rules.position IS 'Reihenfolge – Anzeige';

-- Zusammenfassung eines Unterschieds (neu, gestrichen, geändert)
ALTER TABLE act_version_differences ADD COLUMN summary jsonb NOT NULL DEFAULT '{}';
COMMENT ON COLUMN act_version_differences.summary IS 'Zusammenfassung – Anzahl neu, gestrichen, geändert';

-- Redaktionelle Stammangaben ohne eigene Tabelle: Leitfaden, Eckwerte, Bezeichnungen, Karte der Schulträger, Stand der Daten
CREATE TABLE reference_data (
    data_key    text PRIMARY KEY,
    value       json NOT NULL,   -- json statt jsonb: die Reihenfolge der Schlüssel zählt (Legenden)
    updated_at  timestamptz NOT NULL DEFAULT now()
);
COMMENT ON TABLE reference_data IS 'Stammangaben der Anzeige (Leitfaden, Eckwerte, Bezeichnungen, Schulträgerkarte)';
COMMENT ON COLUMN reference_data.data_key IS 'Schlüssel – z. B. «leitfaden»';
COMMENT ON COLUMN reference_data.value IS 'Wert – JSON';
COMMENT ON COLUMN reference_data.updated_at IS 'Geändert am – Zeitpunkt der letzten Änderung (UTC)';
