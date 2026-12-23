<?php

namespace App\Http\Controllers\Redaktion;

use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use Illuminate\Support\Facades\Gate;

/** Sammlung, Erlass und Fassung aus der Adresse, nur mit dem Recht an dieser Sammlung. */
trait GehoertZurSammlung
{
    private function publisher(string $key): Publisher
    {
        $publisher = Publisher::query()->where('publisher_key', $key)->where('level', 'municipal')->whereNull('deleted_at')->firstOrFail();
        Gate::authorize('publisher.edit', $publisher->id);

        return $publisher;
    }

    private function findAct(Publisher $publisher, string $id): Erlass
    {
        return Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->whereKey($id)->firstOrFail();
    }

    private function findVersion(string $org, string $act, string $id): Fassung
    {
        return Fassung::query()->where('legal_act_id', $this->findAct($this->publisher($org), $act)->id)->whereKey($id)->firstOrFail();
    }
}
