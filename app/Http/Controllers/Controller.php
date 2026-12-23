<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

abstract class Controller
{
    /** Menü und Rahmen brauchen diese Bereiche immer. */
    private const BASE = ['grund', 'gemeinden', 'schulgemeinden', 'organisationen'];

    /**
     * Seite mit den Bereichen, die der Browser über /daten lädt.
     *
     * @param  list<string>  $slices
     * @param  array<string, mixed>  $props
     */
    protected function page(string $component, array $slices = [], array $props = []): Response
    {
        return Inertia::render($component, [...$props, 'bereiche' => [...self::BASE, ...$slices]]);
    }
}
