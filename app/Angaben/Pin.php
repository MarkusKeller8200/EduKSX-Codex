<?php

namespace App\Angaben;

use App\Models\Pruefeinladung;
use Illuminate\Support\Facades\DB;

/**
 * PIN einer Einladung, z. B. «ABCD-EFGH-JKLM» (CDX-F-40): vier Zeichen Kennung, acht zufällige geheime Zeichen (40 Bit). Gespeichert
 * wird nur der Argon2id-Hash des ganzen PIN. Nach fünf Fehlversuchen ist die Einladung gesperrt, bis die Redaktion einen
 * neuen PIN ausstellt.
 */
final class Pin
{
    public const MAX_ATTEMPTS = 5;

    /** Ohne I, O, 0 und 1, die sich verwechseln lassen */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Neuer PIN; ein früherer gilt nicht mehr. Der Klartext wird nirgends gespeichert. */
    public static function issue(Pruefeinladung $invitation): string
    {
        do {
            $prefix = self::random(4);
        } while (Pruefeinladung::query()->where('pin_prefix', $prefix)->exists());
        $secret = self::random(8);
        $invitation->update([
            'pin_prefix' => $prefix, 'pin_hash' => password_hash($prefix.$secret, PASSWORD_ARGON2ID), 'failed_attempts' => 0,
            'status' => 'sent', 'sent_at' => now(), 'redeemed_at' => null,
        ]);

        return implode('-', [$prefix, ...str_split($secret, 4)]);
    }

    /** Einladung zum PIN; null = unbekannt, abgelaufen, gesperrt oder verbraucht (nach aussen nicht unterschieden). */
    public static function redeem(string $input): ?Pruefeinladung
    {
        $pin = (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($input));

        return DB::transaction(function () use ($pin): ?Pruefeinladung {
            $found = strlen($pin) === 12 ? Pruefeinladung::query()->with('campaign')->where('pin_prefix', substr($pin, 0, 4))->lockForUpdate()->first() : null;
            if ($found === null || ! self::usable($found)) {
                password_verify($pin, self::dummy());   // gleich lange Antwort, ob es die Kennung gibt oder nicht

                return null;
            }
            if (! password_verify($pin, $found->pin_hash)) {
                $attempts = $found->failed_attempts + 1;
                $found->update(['failed_attempts' => $attempts, 'status' => $attempts >= self::MAX_ATTEMPTS ? 'locked' : $found->status]);

                return null;
            }
            $found->update(['failed_attempts' => 0, 'status' => 'redeemed', 'redeemed_at' => now()]);

            return $found;
        });
    }

    /** Ausgestellt oder in Prüfung, nicht abgelaufen, Kampagne offen */
    public static function usable(Pruefeinladung $invitation): bool
    {
        return in_array($invitation->status, ['sent', 'redeemed'], true) && $invitation->pin_expires_at->isFuture() && in_array($invitation->campaign->status, ['sending', 'open'], true);
    }

    private static function random(int $length): string
    {
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, 31)];
        }

        return $out;
    }

    private static function dummy(): string
    {
        static $hash = null;

        return $hash ??= password_hash('unbekannt', PASSWORD_ARGON2ID);
    }
}
