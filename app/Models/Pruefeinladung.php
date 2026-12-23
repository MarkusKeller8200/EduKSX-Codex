<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Einladung eines Schulträgers, seine Angaben zu prüfen; der PIN ist nur als Hash gespeichert.
 *
 * @property string $id
 * @property string $campaign_id
 * @property string|null $school_community_id
 * @property string|null $municipality_id
 * @property string|null $recipient_email
 * @property string $channel
 * @property string $pin_hash
 * @property Carbon $pin_expires_at
 * @property int $failed_attempts
 * @property string $status
 * @property Kampagne $campaign
 */
class Pruefeinladung extends Inhalt
{
    public const STATUSES = ['prepared' => 'vorbereitet', 'sent' => 'PIN ausgestellt', 'redeemed' => 'in Prüfung', 'confirmed' => 'bestätigt', 'corrected' => 'Korrekturen', 'expired' => 'abgelaufen', 'revoked' => 'zurückgezogen', 'locked' => 'gesperrt'];

    protected $table = 'data_review_invitations';

    protected $hidden = ['pin_hash'];

    protected $casts = ['pin_expires_at' => 'datetime', 'sent_at' => 'datetime', 'redeemed_at' => 'datetime'];

    /** @return BelongsTo<Kampagne, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Kampagne::class, 'campaign_id');
    }

    /** @return HasMany<Korrektur, $this> */
    public function corrections(): HasMany
    {
        return $this->hasMany(Korrektur::class, 'invitation_id');
    }
}
