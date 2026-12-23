<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Unveränderliche Fassung einer Normenhierarchie (CDX-F-30).
 *
 * @property int $version_number
 * @property Carbon $valid_from
 * @property Carbon|null $valid_until
 * @property array<string, mixed> $snapshot
 * @property array<string, mixed>|null $change_summary
 * @property string|null $change_note
 */
class Hierarchiefassung extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'norm_hierarchy_versions';

    protected $guarded = ['id'];

    protected $casts = ['snapshot' => 'array', 'change_summary' => 'array', 'valid_from' => 'datetime', 'valid_until' => 'datetime'];
}
