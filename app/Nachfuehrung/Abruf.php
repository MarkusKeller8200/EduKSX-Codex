<?php

namespace App\Nachfuehrung;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;

/** Schonender Abruf amtlicher Seiten: nur bekannte Server, eine Anfrage nach der anderen, mit Pause (CDX-NF-02). */
final class Abruf
{
    private const HOSTS = ['fedlex.data.admin.ch', 'www.fedlex.admin.ch', 'www.zh.ch', 'www.notes.zh.ch'];

    private const PAUSE = 400;

    private const MAX_BYTES = 25 * 1024 * 1024;

    /** @param  array<string, string>  $query */
    public static function get(string $url, array $query = [], string $accept = '*/*'): string
    {
        self::check($url);
        Sleep::for(self::PAUSE)->milliseconds();
        $body = self::client($accept)->get($url, $query)->throw()->body();
        if (strlen($body) > self::MAX_BYTES) {
            throw new RuntimeException('Die Antwort ist zu gross.');
        }

        return $body;
    }

    private static function client(string $accept): PendingRequest
    {
        return Http::timeout(60)->connectTimeout(10)->retry(2, 2000)->withHeaders(['Accept' => $accept, 'User-Agent' => 'EduKSX-Codex (Abgleich amtlicher Fassungen)'])
            ->withOptions(['allow_redirects' => ['max' => 3, 'protocols' => ['https'], 'on_redirect' => fn ($request, $response, $uri) => self::check((string) $uri)]]);
    }

    private static function check(string $url): void
    {
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! in_array(parse_url($url, PHP_URL_HOST), self::HOSTS, true)) {
            throw new RuntimeException('Diese Adresse gehört nicht zu Fedlex oder ZH-Lex.');
        }
    }
}
