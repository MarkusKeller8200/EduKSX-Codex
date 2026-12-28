<?php

namespace Tests\Feature;

use App\Models\Erlass;
use App\Models\Inhaltsaenderung;
use App\Models\Publisher;
use App\Models\User;
use App\Pflege\Pruefung;
use App\Sammlung\Muster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $this->assertSame(['Gemeindeordnung', '100.1'], [$act->refresh()->title, $act->getAttribute('order_number')]);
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
        $this->get(self::URL)->assertInertia(fn (AssertableInertia $p) => $p->component('redaktion/muster')->has('eintraege', 59)->where('eintraege.1.stand', 'fehlt')->where('eintraege.2.stand', 'offen'));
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
        $base = ['entry_key' => 'm1', 'number' => '100.0', 'title' => 'Gemeindeordnung', 'area_number' => 1, 'area_title' => 'Gemeinde – Behörden – Verwaltung', 'document_key' => 'p1', 'position' => 1];
        foreach ([$base, [...$base, 'entry_key' => 'neu', 'number' => '100.99', 'title' => 'Neues Muster', 'document_key' => 'p2', 'position' => 60]] as $entry) {
            $this->post('/redaktion/inhalte/template_entries/eintrag', ['eintrag' => $entry])->assertSessionHasNoErrors();
            $item = Inhaltsaenderung::query()->where('publication_status', 'draft')->firstOrFail();
            $this->post("/redaktion/importe/{$item->content_import_id}/entscheid", ['entscheid' => 'veroeffentlichen', 'eintraege' => [$item->id]])->assertSessionHasNoErrors();
        }
        $this->assertNotNull($act->refresh()->getAttribute('template_entry_id'));
        $this->get(self::URL)->assertInertia(fn (AssertableInertia $p) => $p->has('eintraege', 60)->where('eintraege.0.nummer', '100.0')->where('eintraege.0.stand', 'zugeordnet'));
        $this->post('/redaktion/inhalte/template_entries/eintrag', ['eintrag' => [...$base, 'entry_key' => 'doppelt', 'number' => '100.99']])->assertSessionHasErrors('eintrag');
    }

    public function test_dreistellige_nummern_und_fuehrungsdokumente_ohne_nummer(): void
    {
        $numbers = Muster::entries()->pluck('number', 'entry_key');
        $this->assertSame(['120.1', '400.1.1', '310.1', null], [$numbers['m9'], $numbers['m29'], $numbers['m47'], $numbers['m17']]);
        $this->assertSame(8, $numbers->filter(fn (?string $n): bool => $n === null)->count());
        $this->assertSame([], $numbers->filter()->reject(fn (string $n): bool => preg_match('/^\d{3}(\.\d+){1,2}$/', $n) === 1)->all());
        $this->assertSame(['120 Personalrecht', 'Ohne Nummer: Führungsdokumente ausserhalb der Rechtssammlung'], [Muster::group('120.1'), Muster::group(null)]);

        // Nummer und Titel übernehmen lässt die eigene Nummer stehen, wenn das Muster keine hat
        $act = $this->act();
        $act->update(['order_number' => '7.7']);
        $this->put(self::URL.'/'.$this->entry('m17'), ['erlass' => $act->id, 'uebernehmen' => true])->assertSessionHasNoErrors();
        $this->assertSame(['Schulprogramm', '7.7'], [$act->refresh()->title, $act->getAttribute('order_number')]);
    }

    public function test_umstellung_laesst_zuordnung_und_geaenderte_eintraege_stehen(): void
    {
        $migration = require database_path('migrations/2026_12_24_220000_three_digit_template_numbers.php');
        (require database_path('migrations/2026_12_28_030000_complete_catalogue_and_template.php'))->down();
        $act = $this->act();
        $this->put(self::URL.'/'.$this->entry('m9'), ['erlass' => $act->id])->assertSessionHasNoErrors();
        $migration->down();
        $this->assertSame([40, '1.09'], [DB::table('template_entries')->count(), DB::table('template_entries')->where('entry_key', 'm9')->value('number')]);
        DB::table('template_entries')->where('entry_key', 'm10')->update(['number' => '1.77', 'lock_version' => 2]);
        $migration->up();
        $this->assertSame(['120.1', '1.77', 54], [DB::table('template_entries')->where('id', $act->refresh()->getAttribute('template_entry_id'))->value('number'), DB::table('template_entries')->where('entry_key', 'm10')->value('number'), DB::table('template_entries')->count()]);
    }

    public function test_pflichtkatalog_und_muster_fuehren_dieselben_dokumente(): void
    {
        $catalogue = DB::table('mandatory_documents')->whereNull('deleted_at')->orderBy('document_key')->pluck('document_key')->all();
        $this->assertCount(59, $catalogue);
        $this->assertSame($catalogue, DB::table('template_entries')->orderBy('document_key')->pluck('document_key')->all());
        $this->assertSame([], Muster::entries()->whereNull('obligation')->pluck('entry_key')->all());

        // die ergänzten Nummern stehen beim übergeordneten Erlass
        $numbers = Muster::entries()->pluck('number')->filter()->values();
        foreach (['110.1' => '110.1.1', '120.1' => '120.1.1', '140.2' => '150.1', '150.1' => '150.2', '300.1' => '300.1.1', '500.2' => '510.1', '510.1' => '510.2'] as $before => $after) {
            $this->assertSame($after, $numbers[$numbers->search((string) $before, true) + 1], (string) $before);
        }
    }

    public function test_nachtrag_laesst_eintraege_der_redaktion_stehen(): void
    {
        $migration = require database_path('migrations/2026_12_28_030000_complete_catalogue_and_template.php');
        $order = Muster::entries()->pluck('entry_key')->all();
        $migration->down();
        $this->assertSame([40, 54], [DB::table('mandatory_documents')->count(), DB::table('template_entries')->count()]);
        DB::table('template_entries')->where('entry_key', 'm25')->update(['title' => 'Eigener Titel']);
        $row = (array) DB::table('mandatory_documents')->where('document_key', 'p1')->first();
        DB::table('mandatory_documents')->insert([...$row, 'id' => (string) Str::uuid7(), 'document_key' => 'p47', 'document' => 'Von der Redaktion']);
        $migration->up();
        $migration->up();
        $this->assertSame([59, 59, 'Von der Redaktion', 'Eigener Titel'], [DB::table('mandatory_documents')->count(), DB::table('template_entries')->count(),
            DB::table('mandatory_documents')->where('document_key', 'p47')->value('document'), DB::table('template_entries')->where('entry_key', 'm25')->value('title')]);
        $this->assertSame($order, Muster::entries()->pluck('entry_key')->all());
    }

    #[DataProvider('titles')]
    public function test_vorschlag_nach_titel(string $title, string $key): void
    {
        $this->assertSame($key, Muster::similar($title)->entry_key ?? null);
    }

    /** @return iterable<string, array{string, string}> Titel aus erfassten Sammlungen */
    public static function titles(): iterable
    {
        yield 'Verordnung' => ['Entschädigungsverordnung (EVO)', 'm5'];
        yield 'Reglement dazu' => ['Entschädigungsreglement (ESR)', 'm55'];
        yield 'Ausführung zur Entschädigung' => ['Ausführungsbestimmungen zur Entschädigungsverordnung', 'm55'];
        yield 'Personalverordnung' => ['Personalverordnung', 'm9'];
        yield 'Vollziehung' => ['2022.08.01 Personalverordnung Vollziehungsbestimmungen', 'm56'];
        yield 'Vertrag der Schule' => ['Anschlussvertrag Musikschule', 'm57'];
        yield 'Schulpsychologischer Dienst' => ['2.9 Anschlussvertrag Schulpsychologischer Dienst', 'm43'];
        yield 'Tarif' => ['Tarife Schul- & Ferienhort', 'm58'];
        yield 'Reglement mit Tarif' => ['Tagesstrukturreglement mit Betreuungstarif', 'm25'];
        yield 'Urlaub der Lernenden' => ['Absenzen und Urlaube von Schülerinnen und Schülern', 'm45'];
        yield 'Haushaltführung' => ['2023.08.01 Erlass ueber die Haushaltfuehrung mit Globalbudget', 'm59'];
    }

    public function test_ergaenzung_des_pflichtkatalogs_ist_eine_gueltige_lieferung(): void
    {
        $bundle = json_decode((string) file_get_contents(database_path('data/pflichtkatalog-ergaenzung.json')), true, flags: JSON_THROW_ON_ERROR);
        $check = new Pruefung;
        foreach ($bundle['mandatory_documents'] as $entry) {
            $this->assertSame(['outcome' => 'ok', 'messages' => []], $check->check('mandatory_documents', $entry), $entry['document_key']);
        }
        // jedes neue Muster erkennt den eigenen Titel und keinen anderen
        foreach (Muster::entries()->filter(fn (object $e): bool => (int) substr($e->entry_key, 1) > 40) as $entry) {
            $this->assertSame($entry->entry_key, Muster::similar($entry->title)->entry_key ?? null, $entry->title);
        }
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
        yield 'Nummer und Titel' => ['100.1 Gemeindeordnung.pdf', 'm1'];
        yield 'Unterstrich und Datum' => ['100.1_Gemeindeordnung_2024-03-12.pdf', 'm1'];
        yield 'Dateiname nach Konzept' => ['120.1_2022-08-01_Personalverordnung.pdf', 'm9'];
        yield 'ohne Nummer im Muster' => ['Schulprogramm.pdf', 'm17'];
        yield 'frühere Nummer' => ['1.01 Gemeindeordnung.pdf', null];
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
