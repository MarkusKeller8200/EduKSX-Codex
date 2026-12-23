<?php

namespace App\Support;

use Illuminate\Support\Collection;
use stdClass;

/** Gruppierte Zeilen einer Abfrage. */
final class Zeilen
{
    /**
     * Zeilen einer Gruppe, leer wenn es keine gibt.
     *
     * @param  Collection<array-key, Collection<int, stdClass>>  $groups
     * @return Collection<int, stdClass>
     */
    public static function of(Collection $groups, int|string|null $key): Collection
    {
        /** @var Collection<int, stdClass> $empty */
        $empty = new Collection;

        return $key === null ? $empty : $groups->get($key) ?? $empty;
    }
}
