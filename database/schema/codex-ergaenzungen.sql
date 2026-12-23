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

-- Entwurf und Freigabe: die Änderung bleibt beim Importlauf, bis ein Mensch sie freigibt (CDX-F-23)
ALTER TABLE content_import_items ADD COLUMN payload json;
ALTER TABLE content_import_items ADD COLUMN publication_status text NOT NULL DEFAULT 'none' CHECK (publication_status IN ('none','draft','published','rejected'));
ALTER TABLE content_import_items ADD COLUMN decided_at timestamptz;
ALTER TABLE content_import_items ADD COLUMN decided_by_id uuid;
CREATE INDEX content_import_items_publication_status_index ON content_import_items (publication_status);
COMMENT ON COLUMN content_import_items.payload IS 'Inhalt – vollständiger neuer Stand im Importformat';
COMMENT ON COLUMN content_import_items.publication_status IS 'Freigabe – none=keine Änderung bzw. Probelauf; draft=Entwurf; published=veröffentlicht; rejected=abgelehnt';
COMMENT ON COLUMN content_import_items.decided_at IS 'Entschieden am – Freigabe oder Ablehnung';
COMMENT ON COLUMN content_import_items.decided_by_id IS 'Entschieden von – Redaktion (ohne Constraint)';

ALTER TABLE publishers ADD COLUMN embed_css text;
COMMENT ON COLUMN publishers.embed_css IS 'Eigenes CSS – nur für die Einbettung auf der Website der Gemeinde (CX4), beim Speichern geprüft';

-- Der PIN beginnt mit einer Kennung, über die der Hash gefunden wird; geheim ist nur der Rest (CDX-F-40)
ALTER TABLE data_review_invitations ADD COLUMN pin_prefix text UNIQUE;
COMMENT ON COLUMN data_review_invitations.pin_prefix IS 'PIN (Kennung) – erste vier Zeichen, zum Auffinden der Einladung; leer = noch kein PIN ausgestellt';

-- Jeder Fremdschlüssel mit Index (DB-Standard E5)
CREATE INDEX legal_act_topics_topic_id_idx ON legal_act_topics (topic_id);
CREATE INDEX matrix_cell_acts_legal_act_id_idx ON matrix_cell_acts (legal_act_id);
CREATE INDEX parent_guide_documents_legal_act_id_idx ON parent_guide_documents (legal_act_id);
CREATE INDEX parent_guide_topic_hierarchies_norm_hierarchy_id_idx ON parent_guide_topic_hierarchies (norm_hierarchy_id);
CREATE INDEX school_community_members_municipality_id_idx ON school_community_members (municipality_id);
