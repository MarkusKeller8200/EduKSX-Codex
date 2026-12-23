<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * Konto der Redaktion bzw. Administration (CX2). Lesen braucht kein Konto; Konten legt die Administration an.
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property Carbon|null $last_login_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    public const ROLES = ['reader' => 'Lesen', 'editor' => 'Redaktion', 'admin' => 'Administration'];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_step'];

    protected $attributes = ['role' => 'reader', 'is_active' => true];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /** @return BelongsToMany<Publisher, $this> */
    public function publishers(): BelongsToMany
    {
        return $this->belongsToMany(Publisher::class, 'publisher_editors');
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function isAdmin(): bool
    {
        return $this->is_active && $this->role === 'admin';
    }

    public function isEditor(): bool
    {
        return $this->is_active && in_array($this->role, ['editor', 'admin'], true);
    }

    /** Redaktion der ganzen Sammlung (ohne Zuteilung) oder genau dieses Herausgebers. */
    public function mayEditPublisher(string $publisherId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        if (! $this->isEditor()) {
            return false;
        }
        $assigned = $this->publishers()->pluck('publishers.id');

        return $assigned->isEmpty() || $assigned->contains($publisherId);
    }

    /** Redaktion der gemeinsamen Inhalte (Hierarchien, Rechtsgrundlagen, Pflichtkatalog): Konten ohne Zuteilung. */
    public function mayEditShared(): bool
    {
        return $this->isAdmin() || ($this->isEditor() && $this->publishers()->doesntExist());
    }
}
