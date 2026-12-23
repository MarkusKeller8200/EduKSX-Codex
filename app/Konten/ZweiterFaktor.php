<?php

namespace App\Konten;

use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\RecoveryCodes;
use EduKSX\Core\Auth\Totp;

/** Zweiter Faktor (TOTP) mit Wiederherstellungscodes, jeder Code gilt nur einmal. Bausteine aus eduksx/core. */
final class ZweiterFaktor
{
    /** Noch nicht bestätigter Schlüssel, bei Bedarf neu. */
    public function pending(User $user): string
    {
        if ($user->two_factor_secret === null) {
            $user->forceFill(['two_factor_secret' => Totp::secret()])->save();
        }

        return (string) $user->two_factor_secret;
    }

    /** @return list<string>|null Wiederherstellungscodes im Klartext, nur dieses eine Mal; null = Code falsch */
    public function confirm(User $user, string $code): ?array
    {
        if ($user->hasTwoFactor() || $user->two_factor_secret === null || ! $this->verify($user, $code)) {
            return null;
        }
        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        LocalLogin::log('mfa.enabled', details: ['account' => $user->id]);

        return $this->renewCodes($user);
    }

    /** Code aus der App oder Wiederherstellungscode; dieser ist danach verbraucht. */
    public function check(User $user, string $code): bool
    {
        if (! $user->hasTwoFactor()) {
            return false;
        }
        if ($this->verify($user, $code)) {
            return true;
        }
        $remaining = RecoveryCodes::use($code, $user->two_factor_recovery_codes ?? []);
        if ($remaining === null) {
            return false;
        }
        $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();
        LocalLogin::log('mfa.recovery_used', details: ['account' => $user->id, 'remaining' => count($remaining)]);

        return true;
    }

    /** @return list<string> */
    public function renewCodes(User $user): array
    {
        ['plain' => $plain, 'hashes' => $hashes] = RecoveryCodes::generate();
        $user->forceFill(['two_factor_recovery_codes' => $hashes])->save();

        return $plain;
    }

    /** Zurücksetzen durch die Administration, z. B. nach Geräteverlust: auch die Passkeys gelten nicht mehr. */
    public function reset(User $user): void
    {
        Passkeys::forgetAccount($user->id);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
        LocalLogin::log('mfa.reset', details: ['account' => $user->id]);
    }

    private function verify(User $user, string $code): bool
    {
        $step = Totp::verify((string) $user->two_factor_secret, $code, $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();
        }

        return $step !== null;
    }
}
