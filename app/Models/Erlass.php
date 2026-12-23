<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Erlass oder weiteres Dokument einer Rechtssammlung.
 *
 * @property string $id
 * @property string $publisher_id
 * @property string|null $section_id
 * @property string $act_key
 * @property string $title
 * @property int $position
 */
class Erlass extends Inhalt
{
    protected $table = 'legal_acts';

    /** @return HasMany<Fassung, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(Fassung::class, 'legal_act_id');
    }
}
