<?php

namespace App\Ki;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use JsonException;
use SensitiveParameter;

/**
 * Eigener Zugang einer Person zu einem KI-Anbieter (#54). Mit Konto bleibt er verschlüsselt gespeichert, ohne Konto nur
 * verschlüsselt in der Sitzung. Der Schlüssel geht nie zurück an den Browser.
 */
final readonly class Zugang
{
    private const SESSION = 'ki.zugang';

    public function __construct(public string $provider, #[SensitiveParameter] public string $key, public ?string $product, public string $model) {}

    public static function of(Request $request): ?self
    {
        $user = $request->user();
        $row = $user === null
            ? ['encrypted' => $request->session()->get(self::SESSION)]
            : (array) DB::table('ai_accesses')->where('user_id', $user->getAuthIdentifier())->first();
        try {
            if ($user === null) {
                $row = is_string($row['encrypted']) ? (array) json_decode(Crypt::decryptString($row['encrypted']), true, 4, JSON_THROW_ON_ERROR) : [];
            } elseif ($row !== []) {
                $row['api_key'] = Crypt::decryptString($row['api_key']);
            }
        } catch (DecryptException|JsonException) {
            return null;   // anderer APP_KEY: neu hinterlegen
        }

        return $row === [] || config("ki.providers.{$row['provider']}") === null ? null : new self($row['provider'], $row['api_key'], $row['product_id'], $row['model']);
    }

    public function save(Request $request): void
    {
        $values = ['provider' => $this->provider, 'product_id' => $this->product, 'model' => $this->model];
        $user = $request->user();
        if ($user === null) {
            $request->session()->put(self::SESSION, Crypt::encryptString(json_encode([...$values, 'api_key' => $this->key], JSON_THROW_ON_ERROR)));
        } else {
            DB::table('ai_accesses')->updateOrInsert(['user_id' => $user->getAuthIdentifier()], [...$values, 'api_key' => Crypt::encryptString($this->key), 'created_at' => now()]);
        }
    }

    public static function forget(Request $request): void
    {
        $request->session()->forget(self::SESSION);
        if ($request->user() !== null) {
            DB::table('ai_accesses')->where('user_id', $request->user()->getAuthIdentifier())->delete();
        }
    }

    /** @return array{anbieter: string, name: string, ort: string, modell: string, ende: string} für die Anzeige, ohne Schlüssel */
    public function shown(): array
    {
        return ['anbieter' => $this->provider, 'name' => (string) config("ki.providers.{$this->provider}.name"), 'ort' => (string) config("ki.providers.{$this->provider}.ort"), 'modell' => $this->model, 'ende' => substr($this->key, -4)];
    }
}
