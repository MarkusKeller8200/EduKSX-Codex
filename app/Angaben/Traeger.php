<?php

namespace App\Angaben;

use App\Bestand\Felder;
use App\Models\Pruefeinladung;
use App\Models\Standort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Angaben eines Schulträgers zur Prüfung: Verwaltungen, Schulanlagen, Mitgliedgemeinden (Schulgemeinde oder Einheitsgemeinde). */
final class Traeger
{
    public function __construct(public readonly string $table, public readonly stdClass $row) {}

    public static function of(Pruefeinladung $invitation): self
    {
        $table = $invitation->school_community_id !== null ? 'school_communities' : 'municipalities';

        return new self($table, DB::table($table)->where('id', $invitation->school_community_id ?? $invitation->municipality_id)->first() ?? abort(404));
    }

    /**
     * Alle Schulträger: Schulgemeinden und Gemeinden mit eigener Schule.
     *
     * @return Collection<int, self>
     */
    public static function all(): Collection
    {
        return DB::table('school_communities')->get()->map(fn (stdClass $r): self => new self('school_communities', $r))
            ->concat(DB::table('municipalities')->where('municipality_kind', '<>', 'PG')->get()->map(fn (stdClass $r): self => new self('municipalities', $r)))
            ->sortBy(fn (self $t): string => str($t->name())->ascii('de')->lower()->toString())->values();
    }

    /**
     * Auswahl nach Gemeindeart und Bezirk (#70); innerhalb einer Liste genügt ein Treffer, leere Listen schränken nicht ein.
     *
     * @param  array{kinds?: list<string>, districts?: list<string>}|null  $selection
     * @return Collection<int, self>
     */
    public static function selected(?array $selection): Collection
    {
        $kinds = $selection['kinds'] ?? [];
        $districts = $selection['districts'] ?? [];

        return self::all()->filter(fn (self $t): bool => ($kinds === [] || in_array($t->kind(), $kinds, true)) && ($districts === [] || in_array($t->district(), $districts, true)))->values();
    }

    public function district(): string
    {
        return $this->row->district;
    }

    public function isCommunity(): bool
    {
        return $this->table === 'school_communities';
    }

    public function name(): string
    {
        return $this->row->name;
    }

    public function kind(): string
    {
        return $this->isCommunity() ? implode('-', array_filter([$this->row->community_kind, $this->row->school_level])) : (string) $this->row->municipality_kind;
    }

    /** @return Collection<int, Standort> */
    public function administrations(): Collection
    {
        $keys = Felder::json($this->row->extra)['verwaltungen'] ?? [];

        return Standort::query()->where('is_main_administration', true)->whereIn('site_key', $keys)->whereNull('deleted_at')->orderBy('position')->get();
    }

    /** @return Collection<int, Standort> */
    public function sites(): Collection
    {
        $name = $this->name();

        return Standort::query()->where('is_main_administration', false)->where('is_active', true)->whereNull('deleted_at')
            ->where(function (Builder $q) use ($name): void {
                $q->where('extra->traeger', $name);
                if ($this->isCommunity()) {
                    $q->orWhere('extra->traeger_alt', $name)->orWhere('school_community_id', $this->row->id);
                } else {
                    $q->orWhere('provider_municipality_id', $this->row->id);
                }
            })->orderBy('name')->get();
    }

    /** @return list<string>|null null bei Einheitsgemeinden */
    public function members(): ?array
    {
        return $this->isCommunity() ? array_values(DB::table('school_community_members')->join('municipalities', 'municipalities.id', '=', 'municipality_id')
            ->where('school_community_id', $this->row->id)->orderBy('school_community_members.position')->pluck('municipalities.name')->all()) : null;
    }

    public function email(): ?string
    {
        return $this->administrations()->firstWhere(fn (Standort $s): bool => filled($s->email))?->email;
    }

    /** @return array<string, string> Feld → heutiger Wert einer Verwaltung */
    public static function administration(Standort $site): array
    {
        return array_map(strval(...), [
            'authority_name' => $site->authority_name, 'contact_office' => Felder::json($site->getAttribute('extra'))['kontaktstelle'] ?? '',
            'street' => $site->street, 'postal_locality' => trim("{$site->postal_code} {$site->locality}"), 'phone' => $site->phone, 'email' => $site->email, 'website_url' => $site->website_url,
        ]);
    }
}
