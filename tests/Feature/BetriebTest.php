<?php

namespace Tests\Feature;

use App\Fachlogik\Mitteilungen;
use App\Mail\Rechtsaenderungen;
use App\Models\Empfaenger;
use App\Models\Publisher;
use App\Models\User;
use App\Support\Loeschfristen;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\BestandTestCase;

/** Betrieb: Mitteilungen bei Rechtsänderungen (#37) und Löschfristen (#39) */
final class BetriebTest extends BestandTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 09:00:00');
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'mail.codex.example', 'mail.from.address' => 'codex@codex.example']);
    }

    public function test_mitteilung_nur_eingeschaltet_gesammelt_und_einmal(): void
    {
        Mail::fake();
        [$publisher] = $this->affected();
        $this->recipient($publisher, 'school_administration', 'Verwaltung@schule.example');
        $this->recipient($publisher, 'school_board', 'verwaltung@schule.example', 'all');
        $this->recipient($publisher, 'school_management', 'leitung@schule.example', active: false);
        $this->recipient($publisher, 'municipal_clerk', 'x@schule.example', active: false);
        $this->artisan('codex:mitteilungen')->assertSuccessful();
        Mail::assertNothingSent();

        $this->switchOn(Mitteilungen::SETTING);
        $own = fn (Rechtsaenderungen $m): bool => $m->schluessel === $publisher->publisher_key;
        app(Mitteilungen::class)->send();
        $mails = Mail::sent(Rechtsaenderungen::class, $own);
        $this->assertCount(1, $mails);   // gleiche Adresse in zwei Rollen: eine E-Mail
        $this->assertTrue($mails[0]->hasTo('verwaltung@schule.example'));
        $this->assertNotSame([], array_filter($mails[0]->aenderungen, fn (array $a): bool => ! $a['zur_kenntnis']));
        $text = $mails[0]->render();
        $this->assertStringContainsString('BITTE PRÜFEN', $text);
        $this->assertStringContainsString("/aenderungen/{$publisher->publisher_key}", $text);
        $this->assertStringNotContainsString('&amp;', $text);

        app(Mitteilungen::class)->send();
        $this->assertCount(1, Mail::sent(Rechtsaenderungen::class, $own));
        $this->assertSame([], DB::table('change_notifications')->where('recipient_hash', 'like', '%@%')->get()->all());
    }

    public function test_gescheiterter_versand_wird_wiederholt(): void
    {
        [$publisher] = $this->affected();
        $this->recipient($publisher, 'school_administration', 'verwaltung@schule.example');
        $this->switchOn(Mitteilungen::SETTING);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Server nicht erreichbar'));
        $this->assertSame(0, app(Mitteilungen::class)->send()['verschickt']);
        $this->assertSame(0, DB::table('change_notifications')->count());
    }

    public function test_loeschfristen_erst_nach_dem_einschalten(): void
    {
        $old = User::factory()->create(['is_active' => false, 'email' => 'weg@schule.example']);
        $recent = User::factory()->create(['is_active' => false]);
        $active = User::factory()->create();
        DB::table('users')->whereIn('id', [$old->id, $active->id])->update(['updated_at' => now()->subMonths(13)]);
        DB::table('invitation_tokens')->insert(['email' => 'weg@schule.example', 'token' => 'x', 'created_at' => now()]);
        DB::table('data_changes')->delete();
        foreach ([['legal_acts', 13], ['legal_acts', 1], ['users', 13]] as [$type, $months]) {
            DB::table('data_changes')->insert(['event_id' => (string) Str::uuid7(), 'subject_type' => $type, 'subject_id' => (string) Str::uuid7(), 'action' => 'updated', 'changes' => '{}',
                'actor_type' => 'user', 'source' => 'web', 'transaction_id' => (string) Str::uuid7(), 'schema_version' => 1, 'actor_id' => $active->id, 'actor_label' => 'Beispiel Person', 'occurred_at' => now()->subMonths($months)]);
        }
        DB::table('service_account_audit')->insert(['event_id' => (string) Str::uuid7(), 'action' => 'service.created', 'result' => 'ok', 'actor_id' => $active->id, 'created_at' => now()->subMonths(13)]);
        $this->artisan('codex:loeschfristen')->expectsOutputToContain('Probelauf')->assertSuccessful();
        $this->assertNotNull($old->fresh());

        $this->switchOn(Loeschfristen::SETTING);
        $this->artisan('codex:loeschfristen --trocken')->assertSuccessful();
        $this->assertNotNull($old->fresh());
        $this->artisan('codex:loeschfristen')->assertSuccessful();
        $this->assertSame([null, false, false], [$old->fresh(), $recent->fresh() === null, $active->fresh() === null]);
        $this->assertSame(0, DB::table('invitation_tokens')->count());
        $this->assertSame(1, DB::table('service_account_audit')->where('action', 'service.created')->count(), 'Den Verlauf der Dienstkonten räumt nur der Core auf');
        $this->assertSame([[null, null], [$active->id, 'Beispiel Person']], DB::table('data_changes')->where('subject_type', 'legal_acts')->orderBy('occurred_at')->get()->map(fn ($r): array => [$r->actor_id, $r->actor_label])->all());
        $this->assertFalse(DB::table('data_changes')->where('subject_type', 'users')->where('occurred_at', '<', now()->subMonths(12))->exists());
        $this->assertSame(0, array_sum(array_column(app(Loeschfristen::class)->run(true), 'anzahl')));
    }

    public function test_seite_betrieb_nur_fuer_administration_und_mit_frischer_bestaetigung(): void
    {
        $this->actingAs(User::factory()->editor()->create())->get('/admin/betrieb')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/betrieb')->assertInertia(fn (AssertableInertia $p) => $p->component('admin/betrieb')->has('einstellungen', 9)->where('einstellungen.2.wert', false)->has('loeschen', 10));
        $this->put('/admin/betrieb', ['werte' => ['loeschfristen.aktiv' => true]])->assertRedirectContains('/bestaetigen');
        $this->assertFalse(app(Loeschfristen::class)->active());
        $this->withSession([StepUp::SESSION => now()->getTimestamp()]);
        $this->put('/admin/betrieb', ['werte' => ['loeschfristen.konten_monate' => 0]])->assertSessionHasErrors('werte');
        $this->put('/admin/betrieb', ['werte' => ['loeschfristen.aktiv' => true, 'loeschfristen.konten_monate' => 6, 'fremd' => 1]])->assertSessionHasNoErrors();
        app(Settings::class)->flush();
        $this->assertSame([true, 6], [app(Loeschfristen::class)->active(), app(Settings::class)->int('loeschfristen.konten_monate')]);
    }

    private function switchOn(string $key): void
    {
        app(Settings::class)->set([$key => true]);
    }

    /** @return array{Publisher} Organisation mit einem offenen Prüfauftrag */
    private function affected(): array
    {
        $entry = collect(app(Mitteilungen::class)->pending())->first() ?? $this->fail('Keine Rechtsänderung im Bestand');

        return [Publisher::query()->where('publisher_key', $entry['organisation'])->firstOrFail()];
    }

    private function recipient(Publisher $publisher, string $role, string $email, string $on = 'evidence_changed', bool $active = true): void
    {
        Empfaenger::query()->create(['publisher_id' => $publisher->id, 'recipient_role' => $role, 'email' => $email, 'notify_on' => $on, 'is_active' => $active]);
    }
}
