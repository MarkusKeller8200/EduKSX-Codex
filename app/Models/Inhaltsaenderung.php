<?php

namespace App\Models;

use App\Bestand\Felder;
use App\Pflege\Format;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Einzelne Änderung einer Lieferung mit Prüfbericht; als Entwurf bis zur Freigabe (App\Pflege\Freigabe).
 *
 * @property string $id
 * @property string $content_import_id
 * @property string $content_type
 * @property string $content_key
 * @property string $action
 * @property string $outcome
 * @property string $messages
 * @property array<string, mixed>|null $changes
 * @property array<string, mixed>|null $payload
 * @property string $publication_status
 * @property Carbon|null $decided_at
 * @property string|null $decided_by_id
 */
class Inhaltsaenderung extends Model
{
    use HasUuids;

    public const ACTIONS = ['create' => 'neu', 'update' => 'geändert', 'delete' => 'gelöscht', 'unchanged' => 'unverändert'];

    public const PUBLICATION = ['none' => 'keine', 'draft' => 'Entwurf', 'published' => 'veröffentlicht', 'rejected' => 'abgelehnt'];

    protected $table = 'content_import_items';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = ['changes' => 'array', 'payload' => 'array', 'decided_at' => 'datetime'];

    /** @return BelongsTo<Inhaltsimport, $this> */
    public function import(): BelongsTo
    {
        return $this->belongsTo(Inhaltsimport::class, 'content_import_id');
    }

    public function listKey(): string
    {
        return Format::listOf($this->content_type);
    }

    /** @return list<string> */
    public function messageList(): array
    {
        return Felder::phpArray($this->messages);
    }
}
