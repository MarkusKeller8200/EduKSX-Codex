<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fassung eines Erlasses. Entwürfe sieht nur die Redaktion.
 *
 * @property string $id
 * @property string $legal_act_id
 * @property string $label
 * @property string $status
 * @property string|null $valid_from
 * @property string|null $valid_until
 * @property string|null $file_url
 * @property string|null $file_sha256
 * @property string|null $storage_reference
 * @property string|null $text_markdown
 * @property string|null $text_draft
 */
class Fassung extends Inhalt
{
    public const STATUSES = ['draft' => 'Entwurf', 'current' => 'gilt', 'superseded' => 'ersetzt', 'repealed' => 'aufgehoben'];

    protected $table = 'act_versions';

    public $timestamps = false;

    /** @return BelongsTo<Erlass, $this> */
    public function act(): BelongsTo
    {
        return $this->belongsTo(Erlass::class, 'legal_act_id');
    }
}
