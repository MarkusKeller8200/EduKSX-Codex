<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Lieferung redaktioneller Inhalte: Probelauf oder Entwurf (App\Pflege\Lieferung).
 *
 * @property string $id
 * @property string $source_kind
 * @property string $mode
 * @property string $status
 * @property string|null $file_name
 * @property string|null $file_sha256
 * @property string|null $research_note
 * @property string $sources
 * @property array<string, mixed>|null $summary
 * @property string|null $created_by_id
 * @property Carbon $created_at
 */
class Inhaltsimport extends Model
{
    use HasUuids;

    public const SOURCES = ['api' => 'API', 'csv' => 'CSV', 'xlsx' => 'Excel', 'json' => 'JSON', 'ai_research' => 'KI-Recherche', 'manual' => 'von Hand'];

    public const STATUSES = ['received' => 'eingegangen', 'validated' => 'geprüft', 'failed' => 'fehlerhaft', 'applied' => 'als Entwurf übernommen', 'rejected' => 'verworfen'];

    protected $table = 'content_imports';

    protected $guarded = ['id'];

    protected $casts = ['summary' => 'array', 'applied_at' => 'datetime'];

    /** @return HasMany<Inhaltsaenderung, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(Inhaltsaenderung::class, 'content_import_id')->orderBy('position');
    }
}
