<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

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

    /** @return array<string, string> Schlüssel des Knotens → ID */
    public function nodeKeys(): array
    {
        return DB::table('hierarchy_nodes')->where('norm_hierarchy_id', $this->id)->pluck('id', 'node_key')->all();
    }

    /** @return list<array{von: string, nach: string}> abgelehnte Vorschläge */
    public function rejected(): array
    {
        return array_values(DB::table('hierarchy_edges as e')->join('hierarchy_nodes as f', 'f.id', '=', 'from_node_id')->join('hierarchy_nodes as t', 't.id', '=', 'to_node_id')->where('e.norm_hierarchy_id', $this->id)->where('status', 'rejected')
            ->orderBy('f.position')->get(['f.node_key as von', 't.node_key as nach'])->map(fn ($r): array => ['von' => $r->von, 'nach' => $r->nach])->all());
    }
}
