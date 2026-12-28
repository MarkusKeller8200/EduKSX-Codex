<?php

namespace App\Models;

use EduKSX\Core\Eloquent\OptimisticLocking;

/** Relevanz eines Pflichtdokuments für eine Organisation. */
class Pflichtbeurteilung extends Inhalt
{
    use OptimisticLocking;

    /** Gründe für «keine Relevanz» (CDX-F-27) */
    public const REASONS = ['does_not_exist', 'not_to_regulate', 'regulated_elsewhere', 'other'];

    protected $table = 'mandatory_document_assessments';

    /** Setzt «keine Relevanz» mit Grund oder hebt sie auf; Grund und Bemerkung gelten nur ohne Relevanz. */
    public static function decide(string $publisher, string $document, bool $relevant, ?string $reason, ?string $note, mixed $by): self
    {
        return self::updateOrCreate(['publisher_id' => $publisher, 'mandatory_document_id' => $document], [
            'is_relevant' => $relevant, 'reason' => $relevant ? null : $reason, 'note' => $relevant ? null : $note, 'decided_by_id' => $by, 'decided_at' => now(),
        ]);
    }
}
