<?php

namespace Tests\Feature;

use App\Models\Empfaenger;
use App\Models\Publisher;
use App\Models\User;
use EduKSX\Core\Auth\RecoveryCodes;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Auth\Totp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\BestandTestCase;

final class AnmeldungTest extends BestandTestCase
{
    private const PASSWORD = 'vier-zufaellige-Woerter-7';

    public function test_anmeldung_verlangt_passwort_und_code(): void
    {
        $user = $this->account('editor');
        $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch'])->assertSessionHasErrors('email');
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/anmelden/code');
        $this->assertGuest();
        $this->post('/anmelden/code', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/anmelden/code', ['code' => Totp::code($user->two_factor_secret)])->assertRedirect('/redaktion');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['login.failed', 'login.failed', 'login.succeeded'], DB::table('security_events')->where('action', 'like', 'login.%')->orderBy('id')->pluck('action')->all());

        // derselbe Code gilt kein zweites Mal
        $this->post('/abmelden')->assertRedirect('/');
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD]);
        $this->post('/anmelden/code', ['code' => Totp::code($user->two_factor_secret)])->assertSessionHasErrors('code');
    }

    public function test_wiederherstellungscode_gilt_einmal(): void
    {
        $user = $this->account('editor');
        ['plain' => $plain, 'hashes' => $hashes] = RecoveryCodes::generate();
        $user->forceFill(['two_factor_recovery_codes' => $hashes])->save();
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD]);
        $this->post('/anmelden/code', ['code' => $plain[0]])->assertRedirect('/redaktion');
        $this->assertCount(count($plain) - 1, $user->refresh()->two_factor_recovery_codes ?? []);
    }

    public function test_viele_fehlversuche_sperren_kurz(): void
    {
        $user = $this->account('editor');
        foreach (range(1, 5) as $_) {
            $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch']);
        }
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_zehn_fehlversuche_sperren_das_passwort_15_minuten(): void
    {
        $user = $this->account('editor');
        foreach (range(1, 10) as $i) {
            $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch'])->assertSessionHasErrors('email');
            $this->travel($i % 4 === 0 ? 61 : 1)->seconds();
        }
        $this->travel(2)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['email' => 'Zu viele Versuche. Bitte in 13 Minuten nochmals.']);
        $this->assertGuest();
        $this->assertTrue(DB::table('security_events')->where('action', 'login.locked')->where('target_id', $user->id)->exists());

        $this->travel(14)->minutes();
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/anmelden/code');
    }

    public function test_gesperrtes_konto_kommt_nicht_hinein(): void
    {
        $user = $this->account('editor', ['is_active' => false]);
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->actingAs($user)->get('/konto')->assertRedirect('/anmelden');
    }

    public function test_ohne_zweiten_faktor_keine_redaktion_und_administration(): void
    {
        $user = $this->account('admin', secondFactor: false);
        $this->post('/anmelden', ['email' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/konto/zwei-faktor');
        $this->get('/admin')->assertRedirect('/konto/zwei-faktor');
        $this->get('/konto/zwei-faktor')->assertInertia(fn (AssertableInertia $p) => $p->component('konto/zwei-faktor')->where('eingerichtet', false)->has('uri'));
        $this->post('/konto/zwei-faktor', ['code' => Totp::code($user->refresh()->two_factor_secret)])->assertRedirect('/konto/zwei-faktor')->assertSessionHas('codes');
        $this->get('/admin')->assertOk();
    }

    public function test_administration_nur_mit_rolle(): void
    {
        $this->get('/admin')->assertRedirect('/anmelden');
        $this->actingAs($this->account('editor'))->get('/admin')->assertForbidden();
        foreach (['/admin', '/admin/konten', '/admin/dienstkonten', '/admin/protokoll', '/admin/protokoll?art=inhalte'] as $path) {
            $this->actingAs($this->account('admin'))->get($path)->assertOk();
        }
    }

    public function test_konto_anlegen_braucht_bestaetigung_und_ergibt_einladung(): void
    {
        $admin = $this->account('admin');
        $publisher = Publisher::query()->where('publisher_key', 'ps-truellikon')->firstOrFail();
        $data = ['name' => 'Neue Redaktion', 'email' => 'Neu@Codex.example', 'role' => 'editor', 'publishers' => ['ps-truellikon']];
        $this->actingAs($admin)->post('/admin/konten', $data)->assertRedirect('/bestaetigen');
        $this->get('/bestaetigen')->assertOk()->assertSee('Bitte bestätigen');
        $this->withSession([StepUp::SESSION => now()->getTimestamp()])->post('/admin/konten', $data)->assertRedirect('/admin/konten')->assertSessionHas('einladung');

        $user = User::query()->where('email', 'neu@codex.example')->firstOrFail();
        $this->assertTrue($user->publishers->contains($publisher));
        $this->assertFalse($user->mayEditShared());

        $link = session('einladung')['link'];
        $this->post('/abmelden');
        $this->get($link)->assertOk();
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $token = basename((string) parse_url($link, PHP_URL_PATH));
        $set = ['token' => $token, 'email' => $query['email'], 'einladung' => true, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
        $this->post('/passwort-setzen', [...$set, 'password' => 'kurz', 'password_confirmation' => 'kurz'])->assertSessionHasErrors('password');
        $this->post('/passwort-setzen', $set)->assertRedirect('/anmelden');
        $this->post('/passwort-setzen', $set)->assertSessionHasErrors('password');
        $this->post('/anmelden', ['email' => 'neu@codex.example', 'password' => self::PASSWORD])->assertRedirect('/konto/zwei-faktor');
    }

    public function test_letzte_administration_bleibt(): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin)->withSession([StepUp::SESSION => now()->getTimestamp()])
            ->put("/admin/konten/{$admin->id}", ['name' => 'X', 'email' => $admin->email, 'role' => 'editor', 'is_active' => true])->assertSessionHasErrors('role');
        $this->assertTrue($admin->refresh()->isAdmin());
    }

    public function test_dienstkonto_mit_schluessel(): void
    {
        $this->actingAs($this->account('admin'))->withSession([StepUp::SESSION => now()->getTimestamp()]);
        $this->post('/admin/dienstkonten', ['name' => 'Recherche', 'purpose' => 'Entwürfe', 'scopes' => ['codex:content_imports.read']])->assertSessionHasNoErrors();
        $id = DB::table('service_accounts')->value('id');
        $this->post("/admin/dienstkonten/{$id}/schluessel", ['name' => '2027', 'days' => 30])->assertSessionHas('schluessel');
        $key = session('schluessel');
        $this->withToken($key)->getJson('/api/v1/content-imports')->assertOk();
        $this->delete('/admin/dienstkonten/schluessel/'.DB::table('service_account_tokens')->value('id'))->assertRedirect();
        $this->withToken($key)->getJson('/api/v1/content-imports')->assertUnauthorized();
    }

    /** @param  array<string, mixed>  $more */
    private function account(string $role, array $more = [], bool $secondFactor = true): User
    {
        $user = User::query()->create(['name' => "Test {$role}", 'email' => uniqid().'@codex.example', 'password' => self::PASSWORD, 'role' => $role, ...$more]);
        if ($secondFactor) {
            $user->forceFill(['two_factor_secret' => Totp::secret(), 'two_factor_confirmed_at' => now()])->save();
        }

        return $user;
    }

    public function test_meine_daten_enthaelt_alles_und_nichts_von_anderen(): void
    {
        $user = $this->account('editor');
        $other = $this->account('admin');
        $publisher = Publisher::query()->where('publisher_key', 'ps-truellikon')->firstOrFail();
        foreach ([$user, $other] as $n => $account) {
            $account->publishers()->attach($publisher);
            DB::table('auth_passkeys')->insert(['id' => (string) Str::uuid7(), 'account_id' => $account->id, 'user_handle' => str_repeat("h{$n}", 16), 'credential_id' => str_repeat("geheim{$n}", 6), 'public_key' => 'geheim', 'sign_count' => 0, 'transports' => '[]', 'backup_eligible' => false, 'label' => "Gerät {$n}", 'created_on' => now()]);
            DB::table('sessions')->insert(['id' => "s{$n}", 'user_id' => $account->id, 'ip_address' => "192.0.2.{$n}", 'user_agent' => "Browser {$n}", 'payload' => 'geheim', 'last_activity' => time()]);
            Empfaenger::query()->create(['publisher_id' => $publisher->id, 'recipient_role' => ['school_board', 'municipal_clerk'][$n], 'email' => $account->email]);
        }
        $this->actingAs($user);
        $publisher->update(['numbering_note' => 'neu', 'updated_by_id' => $user->id]);
        $response = $this->get('/konto/meine-daten')->assertOk()->assertDownload();
        $sections = $response->json('sections');
        foreach (['account', 'assigned_collections', 'passkeys', 'sessions', 'notification_recipient', 'security_events', 'authorship'] as $name) {
            $this->assertNotSame([], $sections[$name]['rows'], $name);
        }
        $this->assertCount(1, $sections['passkeys']['rows']);
        $content = (string) $response->getContent();
        foreach (['geheim', $other->email, $other->id, 'Gerät 1', '192.0.2.1', (string) $user->password] as $foreign) {
            $this->assertStringNotContainsString($foreign, $content);
        }
        $this->get("/admin/konten/{$other->id}/daten")->assertForbidden();
        $this->actingAs($other)->withSession([StepUp::SESSION => now()->getTimestamp()])->get("/admin/konten/{$user->id}/daten")->assertOk()->assertJsonPath('sections.account.rows.0.email', $user->email);
        $this->assertSame(2, DB::table('security_events')->where('action', 'account.data_exported')->count());
    }

    /** Im Container geht das Protokoll nach stderr; zwischen Meldung und Link darf es nicht erscheinen (#82) */
    public function test_konto_auf_der_konsole_zeigt_nur_meldung_und_link(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'codex-log');
        config()->set(['logging.default' => 'stderr', 'logging.channels.stderr.handler_with.stream' => $file]);
        try {
            $this->artisan('codex:konto', ['email' => 'erste@codex.example', 'name' => 'Erstes Konto', '--rolle' => 'admin'])->expectsOutputToContain('Konto angelegt')->assertSuccessful();
            $this->assertSame('', (string) file_get_contents($file));
        } finally {
            unlink($file);
        }
        $this->assertSame(1, DB::table('security_events')->where('action', 'account.created')->count());
    }
}
