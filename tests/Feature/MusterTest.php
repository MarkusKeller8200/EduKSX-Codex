<?php

namespace Tests\Feature;

use App\Models\Erlass;
use App\Models\Inhaltsaenderung;
use App\Models\Publisher;
use App\Models\User;
use App\Sammlung\Muster;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BestandTestCase;

/** Mustersystematik (#36, CX5–CX8) */
final class MusterTest extends BestandTestCase
{
    private const URL = '/redaktion/sammlungen/ps-truellikon/muster';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->editor()->create());
    }

    public function test_zuordnen_behaelt_nummer_und_titel_oder_uebernimmt_das_muster(): void
    {
        $act = $this->act();
        $title = $act->title;
        $entry = $this->entry('m1');
        $this->put(self::URL."/{$entry}", ['erlass' => $act->id])->assertSessionHasNoErrors();
        $this->assertSame([$entry, $title], [$act->refresh()->getAttribute('template_entry_id'), $act->title]);
        $this->get('/muster')->assertInertia(fn (AssertableInertia $p) => $p->component('muster')->where('muster.organisationen.0.id', 'ps-truellikon')->where('muster.bereiche.0.eintraege.0.zellen.ps-truellikon.0.titel', $title));
        $this->put(self::URL."/{$entry}", ['erlass' => $act->id, 'uebernehmen' => true])->assertSessionHasNoErrors();
        $this->assertSame(['Gemeindeordnung', '1.01'], [$act->refresh()->title, $act->getAttribute('order_number')]);
        $this->get('/muster')->assertInertia(fn (AssertableInertia $p) => $p->where('muster.bereiche.0.eintraege.0.zellen.ps-truellikon.0.titel', 'Gemeindeordnung'));
        $this->put(self::URL."/{$entry}/fehlt")->assertConflict();
        $this->delete(self::URL."/{$entry}")->assertRedirect();
        $this->assertNull($act->refresh()->getAttribute('template_entry_id'));
    }

    public function test_haben_wir_nicht_steht_in_der_gegenueberstellung_als_kein_erlass(): void
    {
        $entry = $this->entry('m2');
        $this->put(self::URL."/{$entry}/fehlt")->assertRedirect();
        $this->put(self::URL."/{$entry}/fehlt")->assertRedirect();
        $this->get('/muster')->assertInertia(fn (AssertableInertia $p) => $p->where('muster.organisationen.0.entschieden', 1)->where('muster.bereiche.0.eintraege.1.zellen.ps-truellikon', [])->missing('muster.bereiche.0.eintraege.2.zellen.ps-truellikon'));
        $this->get(self::URL)->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/muster')->has('eintraege', 40)->where('eintraege.1.stand', 'fehlt')->where('eintraege.2.stand', 'offen'));
    }

    public function test_eindeutige_vorschlaege_uebernehmen(): void
    {
        $unique = count(array_filter(Muster::overview($this->publisher()), fn (array $e): bool => count($e['vorschlag']) === 1));
        $this->assertGreaterThan(0, $unique);
        $this->post(self::URL.'/vorschlaege')->assertRedirect();
        $this->assertSame($unique, Erlass::query()->where('publisher_id', $this->publisher()->id)->whereNotNull('template_entry_id')->count());
    }

    public function test_neue_und_geaenderte_eintraege_lassen_zuordnungen_stehen(): void
    {
        $act = $this->act();
        $this->put(self::URL.'/'.$this->entry('m1'), ['erlass' => $act->id]);
        $base = ['entry_key' => 'm1', 'number' => '1.00', 'title' => 'Gemeindeordnung', 'area_number' => 1, 'area_title' => 'Gemeinde – Behörden – Verwaltung', 'document_key' => 'p1', 'position' => 1];
        foreach ([$base, [...$base, 'entry_key' => 'neu', 'number' => '1.99', 'title' => 'Neues Muster', 'document_key' => 'p2']] as $entry) {
            $this->post('/redaktion/inhalte/template_entries/eintrag', ['eintrag' => $entry])->assertSessionHasNoErrors();
            $item = Inhaltsaenderung::query()->where('publication_status', 'draft')->firstOrFail();
            $this->post("/redaktion/importe/{$item->content_import_id}/entscheid", ['entscheid' => 'veroeffentlichen', 'eintraege' => [$item->id]])->assertSessionHasNoErrors();
        }
        $this->assertNotNull($act->refresh()->getAttribute('template_entry_id'));
        $this->get(self::URL)->assertInertia(fn (AssertableInertia $p) => $p->has('eintraege', 41)->where('eintraege.0.nummer', '1.00')->where('eintraege.0.stand', 'zugeordnet'));
        $this->post('/redaktion/inhalte/template_entries/eintrag', ['eintrag' => [...$base, 'entry_key' => 'doppelt', 'number' => '1.99']])->assertSessionHasErrors('eintrag');
    }

    public function test_nur_eigene_sammlung(): void
    {
        $user = User::factory()->editor()->create();
        $user->publishers()->attach(Publisher::query()->where('publisher_key', 'pg-meilen')->value('id'));
        $this->actingAs($user)->get(self::URL)->assertForbidden();
        $foreign = Erlass::query()->where('publisher_id', '<>', $this->publisher()->id)->firstOrFail();
        $this->actingAs(User::factory()->editor()->create())->put(self::URL.'/'.$this->entry('m1'), ['erlass' => $foreign->id])->assertNotFound();
    }

    #[DataProvider('names')]
    public function test_nomenklatur(string $name, ?string $key): void
    {
        $this->assertSame($key, Muster::exact($name)->entry_key ?? null);
    }

    /** @return iterable<string, array{string, string|null}> */
    public static function names(): iterable
    {
        yield 'Nummer und Titel' => ['1.01 Gemeindeordnung.pdf', 'm1'];
        yield 'Unterstrich und Datum' => ['1.01_Gemeindeordnung_2024-03-12.pdf', 'm1'];
        yield 'nur Titel' => ['Gemeindeordnung', 'm1'];
        yield 'Stand' => ['Spesenreglement (Stand 01.01.2025).pdf', 'm15'];
        yield 'Umlaut' => ['Benützungsreglement Turnhallen.PDF', 'm26'];
        yield 'falsche Nummer' => ['9.01 Gemeindeordnung.pdf', null];
        yield 'mehr als der Titel' => ['Gemeindeordnung Musterwil.pdf', null];
        yield 'leer' => ['.pdf', null];
    }

    private function publisher(): Publisher
    {
        return Publisher::query()->where('publisher_key', 'ps-truellikon')->firstOrFail();
    }

    private function act(): Erlass
    {
        return Erlass::query()->where('publisher_id', $this->publisher()->id)->whereNull('template_entry_id')->whereNotNull('section_id')->orderBy('title')->firstOrFail();
    }

    private function entry(string $key): string
    {
        return (string) DB::table('template_entries')->where('entry_key', $key)->value('id');
    }
}
