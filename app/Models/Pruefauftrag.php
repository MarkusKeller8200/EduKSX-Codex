<?php

namespace App\Models;

use EduKSX\Core\Eloquent\OptimisticLocking;

/** Prüfauftrag nach einer Rechtsänderung (Prüfliste). */
class Pruefauftrag extends Inhalt
{
    use OptimisticLocking;

    protected $table = 'change_review_items';

    protected $casts = ['checked_at' => 'datetime'];

    /** Ergebnis der Prüfung festhalten; wieder offen heisst ohne Bemerkung und ohne Zeitpunkt. */
    public function decide(string $status, ?string $note, mixed $by): void
    {
        $checked = $status !== 'open';
        $this->update(['status' => $status, 'note' => $checked ? $note : null, 'checked_by_id' => $checked ? $by : null, 'checked_at' => $checked ? now() : null]);
    }
}
