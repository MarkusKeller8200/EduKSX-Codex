<?php

namespace App\Support;

use EduKSX\Core\Data\DataClasses;

/**
 * Datenklasse jeder Spalte (DB-Standard B2). Neue Spalten hier eintragen; der Konformitätstest meldet fehlende.
 * Angaben zu Behörden und Schulen sind öffentlich, Konten, Empfänger und Rückmeldungen nicht.
 */
final class Datenklassen
{
    private const COLUMNS = [
        'act_references' => [
            'public' => 'from_act_id to_act_id target_citation location reference_count position',
            'internal' => 'id',
        ],
        'act_version_differences' => [
            'public' => 'old_version_id new_version_id changes changed_locations cosmetic_count summary',
            'internal' => 'id',
        ],
        'act_versions' => [
            'public' => 'legal_act_id label supplement_number published_on valid_from valid_until date_origin status source_url file_url file_type file_size file_sha256 page_count paragraph_count footnote_count text_markdown text_origin captured_on position',
            'internal' => 'id storage_reference extra text_draft text_approved_by_id text_approved_at',
        ],
        'ai_accesses' => [
            'internal' => 'user_id provider product_id model created_at',
            'secret' => 'api_key',
        ],
        'change_notification_recipients' => [
            'internal' => 'id publisher_id recipient_role notify_on is_active created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
            'personal' => 'name email',
        ],
        'change_notifications' => [
            'internal' => 'id difference_id publisher_id recipient_hash notified_at',
        ],
        'change_review_items' => [
            'internal' => 'id difference_id publisher_id legal_act_id hierarchy_edge_id changed_locations grade status note checked_by_id checked_at created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
        ],
        'collection_analyses' => [
            'public' => 'publisher_id analysis_number analysed_on analysis_type remark document_count section_count max_depth type_counts findings',
            'internal' => 'id extra',
        ],
        'content_import_items' => [
            'internal' => 'id content_import_id content_type content_key action outcome messages changes position payload publication_status decided_at decided_by_id',
        ],
        'content_imports' => [
            'internal' => 'id source_kind mode status file_name file_sha256 format_version research_note sources summary applied_at applied_by_id based_on_import_id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
        ],
        'data_corrections' => [
            'internal' => 'id invitation_id target_table target_id field_name status reviewed_at reviewed_by_id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
            'personal' => 'old_value new_value comment',
        ],
        'data_review_campaigns' => [
            'internal' => 'id name starts_on ends_on status selection created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
        ],
        'data_review_invitations' => [
            'internal' => 'id campaign_id school_community_id municipality_id channel pin_prefix pin_expires_at failed_attempts sent_at redeemed_at status created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
            'personal' => 'recipient_email',
            'secret' => 'pin_hash',
        ],
        'guide_topic_notes' => [
            'public' => 'parent_guide_topic_id title publisher_name url note source_class retrieved_at position',
            'internal' => 'id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
        ],
        'guideline_checks' => [
            'public' => 'collection_analysis_id guideline_rule_id status text',
            'internal' => 'id',
        ],
        'guideline_rules' => [
            'public' => 'clause title text is_automatic position',
            'internal' => 'id',
        ],
        'hierarchy_edge_evidences' => [
            'public' => 'hierarchy_edge_id legal_act_id location side excerpt position',
            'internal' => 'id',
        ],
        'hierarchy_edges' => [
            'public' => 'norm_hierarchy_id from_node_id to_node_id relation relation_type reference_count machine_relation status position verified_at',
            'internal' => 'id verified_by_id extra',
        ],
        'hierarchy_node_links' => [
            'public' => 'hierarchy_node_id title url note position',
            'internal' => 'id extra',
        ],
        'hierarchy_nodes' => [
            'public' => 'norm_hierarchy_id node_key level_index legal_act_id citation title act_kind note external_url match_pattern exclusion_pattern position',
            'internal' => 'id extra',
        ],
        'intake_documents' => [
            'internal' => 'id publisher_id file_name file_size file_sha256 storage_reference source status auto_filed reason title order_number section_id act_type document_class valid_from resolved_on issuer template_entry_id legal_act_id act_version_id text_markdown text_draft page_count undo created_at created_by_id updated_at decided_at decided_by_id',
        ],
        'invitation_tokens' => [
            'internal' => 'created_at',
            'personal' => 'email',
            'secret' => 'token',
        ],
        'legal_act_topics' => [
            'public' => 'legal_act_id topic_id',
        ],
        'legal_acts' => [
            'public' => 'publisher_id section_id act_key title original_title abbreviation citation order_number act_type source_class document_class document_class_reviewed issuer publication_place bindingness has_full_text is_verified position template_entry_id',
            'internal' => 'id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id extra',
        ],
        'legal_areas' => [
            'public' => 'number title',
            'internal' => 'id',
        ],
        'legal_bases' => [
            'public' => 'number legal_area_id legal_act_id title citation location relevance source is_generic_source is_verified content_status review_status researched_at reviewed_at published_at',
            'internal' => 'id research_note content_import_id reviewed_by_id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id extra',
        ],
        'mandatory_document_assessments' => [
            'internal' => 'id publisher_id mandatory_document_id is_relevant reason note decided_by_id decided_at created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
        ],
        'mandatory_document_categories' => [
            'public' => 'number title',
            'internal' => 'id',
        ],
        'mandatory_documents' => [
            'public' => 'document_key category_id document obligation intake document_class document_class_reviewed source source_url match_pattern uncertain_pattern exclusion_pattern remark position content_status review_status researched_at reviewed_at published_at',
            'internal' => 'id research_note content_import_id reviewed_by_id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id extra',
        ],
        'matrix_cell_acts' => [
            'public' => 'matrix_cell_id legal_act_id position',
        ],
        'matrix_cells' => [
            'public' => 'matrix_row_id publisher_id status notes assignment',
            'internal' => 'id extra',
        ],
        'matrix_rows' => [
            'public' => 'row_key menu submenu document is_collective obligation is_mandatory intake mandatory_document_id position',
            'internal' => 'id',
        ],
        'municipalities' => [
            'public' => 'bfs_number name district municipality_type municipality_kind is_unified_municipality is_unified_confirmed website_url website_source legal_collection_url capture_status canton vsa_code municipality_kind_source primary_provider_code secondary_provider_code secondary_form links primary_school_provider secondary_school_provider position',
            'internal' => 'id cms created_at updated_at updated_by_id lock_version extra',
        ],
        'norm_hierarchies' => [
            'public' => 'hierarchy_key title short_title hierarchy_group levels note position current_version_number content_status review_status researched_at reviewed_at published_at',
            'internal' => 'id research_note content_import_id reviewed_by_id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id extra',
        ],
        'norm_hierarchy_versions' => [
            'internal' => 'id norm_hierarchy_id version_number valid_from valid_until snapshot change_summary change_note content_import_id published_by_id created_at created_by_id',
        ],
        'parent_guide_documents' => [
            'public' => 'parent_guide_topic_id legal_act_id',
        ],
        'parent_guide_provisions' => [
            'public' => 'parent_guide_topic_id legal_act_id act_version_id location excerpt position',
            'internal' => 'id',
        ],
        'parent_guide_topic_hierarchies' => [
            'public' => 'parent_guide_topic_id norm_hierarchy_id position',
        ],
        'parent_guide_topics' => [
            'public' => 'topic_key title audience questions match_pattern exclusion_pattern position content_status review_status researched_at reviewed_at published_at',
            'internal' => 'id research_note content_import_id reviewed_by_id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id extra',
        ],
        'publication_sources' => [
            'public' => 'source_class_id level authority name publisher_name content url priority versioning bindingness retrieval retrieved_at',
            'internal' => 'id extra',
        ],
        'publisher_editors' => [
            'internal' => 'user_id publisher_id created_at',
        ],
        'publishers' => [
            'public' => 'owner_platform_id publisher_key level authority publisher_type name short_name district municipality_id school_community_id seat website_url legal_collection_url menu_path other_entries structure_note numbering_note is_embeddable has_pdf_preview appearance captured_on position embed_css',
            'internal' => 'id text_notice intake_mode created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id extra',
        ],
        'reference_data' => [
            'public' => 'data_key value',
            'internal' => 'updated_at',
        ],
        'school_communities' => [
            'public' => 'community_type community_kind school_level name short_name district seat is_membership_confirmed canton vsa_code provider_type website_url email phone last_checked_on provider_codes school_area_text links source position',
            'internal' => 'id created_at updated_at lock_version extra',
        ],
        'school_community_members' => [
            'public' => 'school_community_id municipality_id is_confirmed position',
        ],
        'school_sites' => [
            'public' => 'site_key site_type name authority_name vsa_code school_community_id provider_municipality_id provider_note is_provider_derived municipality_id school_level school_district is_main_administration provider_type street postal_code locality canton egid bfs_number latitude longitude coordinate_source position_accuracy_m phone email website_url source source_url last_checked_on personal_data_removed is_active position',
            'internal' => 'id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id extra',
        ],
        'sections' => [
            'public' => 'publisher_id parent_id number title position',
            'internal' => 'id created_at updated_at lock_version',
        ],
        'source_classes' => [
            'public' => 'code title intake',
            'internal' => 'id',
        ],
        'template_entries' => [
            'public' => 'entry_key number title area_number area_title act_type document_class document_key match_pattern exclusion_pattern remark position content_status reviewed_at published_at',
            'internal' => 'id content_import_id reviewed_by_id created_at created_by_id updated_at updated_by_id lock_version deleted_at deleted_by_id',
        ],
        'template_exclusions' => [
            'public' => 'publisher_id template_entry_id decided_at',
            'internal' => 'id decided_by_id',
        ],
        'topics' => [
            'public' => 'topic_key title topic_group position',
            'internal' => 'id',
        ],
        'users' => [
            'internal' => 'id role is_active two_factor_confirmed_at two_factor_last_step created_at updated_at',
            'personal' => 'name email last_login_at',
            'secret' => 'password two_factor_secret two_factor_recovery_codes remember_token',
        ],
    ];

    public static function register(): void
    {
        $map = [];
        foreach (self::COLUMNS as $table => $classes) {
            foreach ($classes as $class => $columns) {
                foreach (explode(' ', $columns) as $column) {
                    $map[$table][$column] = $class;
                }
            }
        }
        DataClasses::define($map);
    }
}
