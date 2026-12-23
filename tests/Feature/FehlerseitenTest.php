<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use RuntimeException;
use Tests\TestCase;

final class FehlerseitenTest extends TestCase
{
    use RefreshDatabase;

    public function test_unbekannte_adresse_zeigt_die_eigene_seite(): void
    {
        $this->get('/gibt-es-nicht')->assertNotFound()
            ->assertInertia(fn (AssertableInertia $p) => $p->component('fehler')->where('titel', 'Seite nicht gefunden')->has('nummer'));
    }

    public function test_fehlendes_recht_wird_auf_deutsch_erklaert(): void
    {
        $this->actingAs(User::factory()->editor()->create())->get('/admin')->assertForbidden()
            ->assertInertia(fn (AssertableInertia $p) => $p->component('fehler')->where('titel', 'Kein Zugriff'));
    }

    public function test_schnittstelle_behaelt_ihr_fehlerformat(): void
    {
        $this->get('/api/v1/gibt-es-nicht')->assertNotFound()->assertHeader('Content-Type', 'application/problem+json');
        $this->getJson('/gibt-es-nicht')->assertNotFound()->assertHeaderMissing('X-Inertia');
    }

    public function test_abgelaufenes_formular_bleibt_stehen(): void
    {
        Route::middleware('web')->post('/_alt', fn () => throw new TokenMismatchException);
        $this->from('/suche')->post('/_alt', [], ['X-Inertia' => 'true'])->assertRedirect('/suche')->assertSessionHasErrors('sitzung');
        $this->post('/_alt')->assertStatus(419)->assertSee('Seite abgelaufen');
    }

    public function test_serverfehler_und_wartung_verraten_nichts_und_laden_ohne_nonce(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_kaputt', fn () => throw new RuntimeException('geheim'));
        $this->get('/_kaputt')->assertInternalServerError()->assertSee('Etwas ist schiefgelaufen')->assertSee('/fehler.css')->assertDontSee('geheim')->assertDontSee('<style', false);
        $this->artisan('down');
        try {
            $this->get('/')->assertServiceUnavailable()->assertSee('Wartung');
        } finally {
            $this->artisan('up');
        }
    }
}
