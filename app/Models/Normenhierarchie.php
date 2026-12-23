<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Redaktioneller Inhalt aus «norm_hierarchies», geändert nur über die Freigabe (App\Pflege\Freigabe).
 *
 * @property string $id
 * @property string $title
 * @property Carbon $created_at
 */
class Normenhierarchie extends Inhalt
{
    protected $table = 'norm_hierarchies';

    /** @return HasMany<Hierarchiefassung, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(Hierarchiefassung::class, 'norm_hierarchy_id');
    }
}
