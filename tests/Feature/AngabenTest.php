<?php

namespace Tests\Feature;

use App\Angaben\Pin;
use App\Angaben\Traeger;
use App\Mail\AngabenPruefen;
use App\Models\Kampagne;
use App\Models\Korrektur;
use App\Models\Pruefeinladung;
use App\Models\Standort;
use App\Models\User;
use EduKSX\Core\Auth\StepUp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia;
use Tests\BestandTestCase;

final class AngabenTest extends BestandTestCase
{
    public function test_kampagne_und_briefe(): void
    {
        $this->actingAs(User::factory()->editor()->create());
        $this->post('/redaktion/angaben', ['name' => 'Beta', 'starts_on' => now()->toDateString(), 'ends_on' => now()->addMonth()->toDateString()])->assertSessionHasNoErrors();
        $campaign = Kampagne::query()->firstOrFail();
        $this->assertSame(174, $campaign->invitations()->count());
        $this->post("/redaktion/angaben/{$campaign->id}/briefe")->assertRedirect('/bestaetigen');
        $this->assertSame(174, $campaign->invitations()->where('status', 'prepared')->count());

        $first = $campaign->invitations()->firstOrFail();
        $page = $this->withSession([StepUp::SESSION => now()->getTimestamp()])->post("/redaktion/angaben/{$campaign->id}/einladungen/{$first->id}/pin")->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(1, preg_match('/[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}/', (string) $page->getContent(), $pin));
        $first->refresh();
        $this->assertStringStartsWith('$argon2id$', $first->pin_hash);
        $this->assertSame(0, DB::table('data_changes')->where('changes', 'like', '%'.$pin[0].'%')->orWhere('changes', 'like', '%$argon2id$%')->count());

        $csv = $this->get("/redaktion/angaben/{$campaign->id}/versandliste.csv")->assertOk()->streamedContent();
        $this->assertStringNotContainsString($pin[0], $csv);
        $this->assertSame(176, count(explode("\n", $csv)));
        $this->get('/redaktion/angaben')->assertInertia(fn (AssertableInertia $p) => $p->has('einladungen', 174)->missing('einladungen.0.pin_hash'));

        $this->withSession([StepUp::SESSION => now()->getTimestamp()])->put("/redaktion/angaben/{$campaign->id}/abschluss")->assertSessionHasNoErrors();
        $this->assertNull(Pin::redeem($pin[0]));
    }

    public function test_kampagne_fuer_eine_auswahl(): void
    {
        $this->actingAs(User::factory()->editor()->create());
        $data = ['name' => 'Kreissekundarschulen', 'starts_on' => now()->toDateString(), 'ends_on' => now()->addMonth()->toDateString()];
        $this->post('/redaktion/angaben', [...$data, 'arten' => ['XY']])->assertSessionHasErrors('arten.0');
        $this->post('/redaktion/angaben', [...$data, 'arten' => ['KSG-S'], 'bezirke' => ['Zürich']])->assertSessionHasErrors('arten');
        $this->post('/redaktion/angaben', [...$data, 'arten' => ['KSG-S']])->assertSessionHasNoErrors();
        $campaign = Kampagne::query()->sole();
        $this->assertSame(25, $campaign->invitations()->count());
        $csv = $this->get("/redaktion/angaben/{$campaign->id}/versandliste.csv")->assertOk()->streamedContent();
        $this->assertSame(25, substr_count($csv, ';KSG-S;'));
        $this->assertSame(27, count(explode("\n", $csv)));
        $this->get('/redaktion/angaben')->assertInertia(fn (AssertableInertia $p) => $p->where('kampagnen.0.auswahl', 'KSG-S')->has('traeger', 174));
        $page = (string) $this->withSession([StepUp::SESSION => now()->getTimestamp()])->post("/redaktion/angaben/{$campaign->id}/briefe")->assertOk()->getContent();
        $this->assertSame(25, preg_match_all('/[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}/', $page));

        $campaign->update(['status' => 'closed']);
        $this->post('/redaktion/angaben', [...$data, 'name' => 'Bezirk', 'bezirke' => ['Bülach']])->assertSessionHasNoErrors();
        $this->assertSame('Bezirk Bülach', Kampagne::query()->where('name', 'Bezirk')->sole()->selectionText());
    }

    public function test_mail_trennt_adresse_und_pin(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'mail.codex.example']);
        Mail::fake();
        [$invitation] = $this->invitation(prepared: true);
        $this->actingAs(User::factory()->editor()->create())->withSession([StepUp::SESSION => now()->getTimestamp()])->post("/redaktion/angaben/{$invitation->campaign_id}/versand")->assertSessionHasNoErrors();
        Mail::assertSent(AngabenPruefen::class, 2);
        $texts = Mail::sent(AngabenPruefen::class)->map(fn (AngabenPruefen $m): string => $m->render())->values();
        $this->assertStringContainsString('/angaben-pruefen', $texts[0]);
        $this->assertDoesNotMatchRegularExpression('/[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}/', $texts[0]);
        $this->assertStringNotContainsString('/angaben-pruefen', $texts[1]);
        $this->assertMatchesRegularExpression('/[A-Z2-9]{4}-[A-Z2-9]{4}-[A-Z2-9]{4}/', $texts[1]);
    }

    public function test_bestaetigen_verbraucht_den_pin(): void
    {
        [$invitation, $pin] = $this->invitation();
        $this->get('/angaben-pruefen')->assertInertia(fn (AssertableInertia $p) => $p->where('traeger', null));
        $this->post('/angaben-pruefen/pin', ['pin' => strtolower(str_replace('-', ' ', $pin))])->assertRedirect('/angaben-pruefen');
        $this->get('/angaben-pruefen')->assertInertia(fn (AssertableInertia $p) => $p->where('traeger.name', 'Volksschulgemeinde Hittnau')->has('traeger.verwaltungen', 1));
        $this->post('/angaben-pruefen', ['alles_stimmt' => true])->assertRedirect('/angaben-pruefen')->assertSessionHas('abschluss');
        $this->assertSame('confirmed', $invitation->refresh()->status);
        $this->post('/angaben-pruefen/pin', ['pin' => $pin])->assertSessionHasErrors('pin');
        $this->post('/angaben-pruefen', ['alles_stimmt' => true])->assertSessionHasErrors('pin');
    }

    public function test_fuenf_fehlversuche_sperren(): void
    {
        [$invitation, $pin] = $this->invitation();
        foreach (range(1, 5) as $_) {
            $this->assertNull(Pin::redeem(substr($pin, 0, 4).'-AAAA-AAAA'));
        }
        $this->assertSame('locked', $invitation->refresh()->status);
        $this->assertNull(Pin::redeem($pin));
        $this->assertNotNull(Pin::redeem(Pin::issue($invitation)));
    }

    public function test_abgelaufener_pin_gilt_nicht(): void
    {
        [$invitation, $pin] = $this->invitation();
        $invitation->update(['pin_expires_at' => now()->subMinute()]);
        $this->assertNull(Pin::redeem($pin));
    }

    public function test_korrekturen_einreichen_und_entscheiden(): void
    {
        [$invitation, $pin] = $this->invitation();
        $owner = Traeger::of($invitation);
        $office = $owner->administrations()->firstOrFail();
        $site = $owner->sites()->firstOrFail();
        $foreign = Standort::query()->where('is_main_administration', true)->whereKeyNot($office->id)->firstOrFail();
        $this->post('/angaben-pruefen/pin', ['pin' => $pin]);
        $data = [
            'alles_stimmt' => false,
            'verwaltungen' => [$office->id => [...Traeger::administration($office), 'phone' => '044 000 00 00', 'postal_locality' => '8335 Hittnau Dorf'], $foreign->id => ['phone' => '044 111 11 11']],
            'anlagen' => [$site->id => ['belongs' => false, 'school_level' => $site->school_level]],
            'fehlend' => "Schulhaus Neu, Testweg 1, 8335 Hittnau, Primar\n", 'mitglieder' => 'Hittnau, Pfäffikon', 'bemerkung' => 'Danke',
        ];
        $this->post('/angaben-pruefen', [...$data, 'alles_stimmt' => true])->assertSessionHasErrors('alles_stimmt');
        $this->post('/angaben-pruefen', $data)->assertSessionHasNoErrors();
        $this->assertSame('corrected', $invitation->refresh()->status);
        $fields = $invitation->corrections()->pluck('field_name')->sort()->values()->all();
        $this->assertSame(['belongs', 'members', 'missing_site', 'phone', 'postal_locality', 'remark'], $fields);

        $editor = User::factory()->editor()->create();
        $this->actingAs($editor)->get('/redaktion/angaben')->assertInertia(fn (AssertableInertia $p) => $p->has('korrekturen', 6));
        foreach ($invitation->corrections as $correction) {
            $this->put("/redaktion/angaben/korrekturen/{$correction->id}", ['uebernehmen' => $correction->field_name !== 'remark'])->assertSessionHasNoErrors();
        }
        $office->refresh();
        $this->assertSame(['044 000 00 00', 'Hittnau Dorf', 'Angabe der Verwaltung'], [$office->phone, $office->locality, $office->getAttribute('source')]);
        $shown = (string) $this->get('/daten/schulstandorte')->getContent();
        $this->assertStringContainsString('044 000 00 00', $shown);
        $this->assertStringContainsString('Schulhaus Neu', $shown);
        $this->assertSame(['Hittnau', 'Pfäffikon (ZH)'], $owner->members());
        $this->assertNotContains($site->id, $owner->sites()->pluck('id')->all());
        $this->assertSame(1, Korrektur::query()->where('status', 'rejected')->count());
    }

    /** @return array{Pruefeinladung, string} */
    private function invitation(bool $prepared = false): array
    {
        $campaign = Kampagne::query()->create(['name' => 'Beta', 'starts_on' => now()->toDateString(), 'ends_on' => now()->addMonth()->toDateString(), 'status' => 'open']);
        $invitation = Pruefeinladung::query()->create([
            'campaign_id' => $campaign->id, 'school_community_id' => DB::table('school_communities')->where('name', 'Volksschulgemeinde Hittnau')->value('id'),
            'recipient_email' => 'schulverwaltung@codex.example', 'channel' => 'email', 'pin_hash' => '', 'pin_expires_at' => now()->addMonth(), 'status' => 'prepared',
        ]);

        return [$invitation, $prepared ? '' : Pin::issue($invitation)];
    }
}
