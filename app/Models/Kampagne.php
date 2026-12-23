<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kampagne «Angaben prüfen» (CDX-F-40).
 *
 * @property string $id
 * @property string $name
 * @property string $starts_on
 * @property string $ends_on
 * @property string $status
 */
class Kampagne extends Inhalt
{
    public const STATUSES = ['draft' => 'Entwurf', 'sending' => 'Versand läuft', 'open' => 'offen', 'closed' => 'abgeschlossen'];

    protected $table = 'data_review_campaigns';

    /** @return HasMany<Pruefeinladung, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Pruefeinladung::class, 'campaign_id');
    }
}
