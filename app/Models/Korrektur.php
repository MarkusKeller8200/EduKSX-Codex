<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Korrekturvorschlag einer Schulverwaltung zu einem Feld.
 *
 * @property string $id
 * @property string $invitation_id
 * @property string $target_table
 * @property string|null $target_id
 * @property string $field_name
 * @property string|null $old_value
 * @property string|null $new_value
 * @property string $status
 * @property Pruefeinladung $invitation
 */
class Korrektur extends Inhalt
{
    public const STATUSES = ['proposed' => 'offen', 'accepted' => 'übernommen', 'rejected' => 'abgelehnt'];

    protected $table = 'data_corrections';

    /** @return BelongsTo<Pruefeinladung, $this> */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Pruefeinladung::class, 'invitation_id');
    }
}
