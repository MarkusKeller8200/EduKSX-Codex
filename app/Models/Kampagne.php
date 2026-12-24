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
 * @property array{kinds: list<string>, districts: list<string>}|null $selection
 */
class Kampagne extends Inhalt
{
    public const STATUSES = ['draft' => 'Entwurf', 'sending' => 'Versand läuft', 'open' => 'offen', 'closed' => 'abgeschlossen'];

    protected $table = 'data_review_campaigns';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['selection' => 'array'];
    }

    /** Auswahl in Worten, z. B. «KSG-S; Bezirk Bülach»; null = alle Schulträger */
    public function selectionText(): ?string
    {
        $parts = [implode(', ', $this->selection['kinds'] ?? []), implode(', ', array_map(fn (string $d): string => "Bezirk {$d}", $this->selection['districts'] ?? []))];

        return implode('; ', array_filter($parts)) ?: null;
    }

    /** @return HasMany<Pruefeinladung, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Pruefeinladung::class, 'campaign_id');
    }
}
