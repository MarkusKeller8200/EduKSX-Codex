<?php

namespace Tests\Feature;

use App\Models\User;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\StepUp;
use EduKSX\Core\Auth\Totp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\BestandTestCase;

/** Passkeys (CX2, #38). Die Prüfung der Signaturen testet der Core; hier gilt es den Rahmen darum. */
final class PasskeyTest extends BestandTestCase
{
    public function test_aufgabe_zum_anmelden_ohne_kontoangabe(): void
    {
        $this->postJson('/anmelden/passkey/optionen')->assertOk()->assertJsonPath('userVerification', 'required')->assertJsonMissingPath('allowCredentials.0');
        $this->from('/anmelden')->post('/anmelden/passkey', ['antwort' => '{}'])->assertRedirect('/anmelden')->assertSessionHasErrors('passkey');
        $this->assertGuest();
    }

    public function test_einrichten_nur_mit_authenticator_app_und_frischer_bestaetigung(): void
    {
        $this->actingAs($this->account(secondFactor: false));
        $this->get('/konto')->assertOk()->assertInertia(fn ($p) => $p->where('passkeys', null));
        $this->withSession($this->fresh())->postJson('/konto/passkeys/optionen')->assertForbidden();

        $user = $this->account();
        $this->flushSession();
        $this->actingAs($user)->postJson('/konto/passkeys/optionen')->assertStatus(423);
        $this->get('/konto/passkeys/bestaetigen')->assertRedirect('/bestaetigen');
        $this->withSession($this->fresh())->get('/konto/passkeys/bestaetigen')->assertRedirect('/konto#passkeys');
        $this->postJson('/konto/passkeys/optionen')->assertOk()->assertJsonPath('user.name', $user->email);
        $this->post('/konto/passkeys', ['antwort' => '{}', 'name' => 'Laptop'])->assertSessionHasErrors('passkey');
        $this->assertSame(0, Passkeys::count($user->id));
    }

    public function test_entfernen_nur_eigene_und_zuruecksetzen_entfernt_alle(): void
    {
        [$user, $other] = [$this->account(), $this->account()];
        [$own, $foreign] = [$this->passkey($user), $this->passkey($other)];
        $this->actingAs($user)->withSession($this->fresh());
        $this->delete("/konto/passkeys/{$foreign}")->assertSessionHasErrors('passkey');
        $this->delete("/konto/passkeys/{$own}")->assertSessionHasNoErrors();
        $this->assertSame([0, 1], [Passkeys::count($user->id), Passkeys::count($other->id)]);

        $this->flushSession();   // eine Bestätigung gilt nur für das Konto, das sie abgegeben hat
        $this->actingAs($this->account('admin'))->withSession($this->fresh())->delete("/admin/konten/{$other->id}/zwei-faktor")->assertSessionHasNoErrors();
        $this->assertSame(0, Passkeys::count($other->id));
    }

    /** @return array<string, int> */
    private function fresh(): array
    {
        return [StepUp::SESSION => now()->getTimestamp()];
    }

    private function passkey(User $user): string
    {
        DB::table('auth_passkeys')->insert(['id' => $id = (string) Str::uuid7(), 'account_id' => $user->id, 'user_handle' => Str::random(20), 'credential_id' => Str::random(30),
            'public_key' => 'x', 'sign_count' => 0, 'backup_eligible' => false, 'label' => 'Laptop', 'created_on' => now()->toDateString()]);

        return $id;
    }

    private function account(string $role = 'editor', bool $secondFactor = true): User
    {
        $user = User::query()->create(['name' => "Test {$role}", 'email' => uniqid().'@codex.example', 'password' => 'vier-zufaellige-woerter-hier', 'role' => $role]);
        if ($secondFactor) {
            $user->forceFill(['two_factor_secret' => Totp::secret(), 'two_factor_confirmed_at' => now()])->save();
        }

        return $user;
    }
}
