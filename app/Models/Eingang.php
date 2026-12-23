<?php

namespace App\Models;

/**
 * Dokument im Eingangskorb einer Sammlung.
 *
 * @property string $id
 * @property string $publisher_id
 * @property string $file_name
 * @property int $file_size
 * @property string $file_sha256
 * @property string $storage_reference
 * @property string $status
 * @property bool $auto_filed
 * @property string|null $reason
 * @property string $title
 * @property string|null $order_number
 * @property string|null $section_id
 * @property string $act_type
 * @property string $document_class
 * @property string|null $valid_from
 * @property string|null $resolved_on
 * @property string|null $issuer
 * @property string|null $template_entry_id
 * @property string|null $legal_act_id
 * @property string|null $act_version_id
 * @property string|null $text_markdown
 * @property string|null $text_draft
 * @property int|null $page_count
 * @property array{new_act: bool, previous: list<array{id: string, valid_until: string|null}>}|null $undo
 */
class Eingang extends Inhalt
{
    protected $table = 'intake_documents';

    protected $casts = ['auto_filed' => 'boolean', 'undo' => 'array'];

    /** Nichts davon ist öffentlich: Die Anzeige muss nicht neu aufgebaut werden. */
    protected static function booted(): void {}
}
