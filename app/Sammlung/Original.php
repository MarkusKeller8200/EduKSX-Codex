<?php

namespace App\Sammlung;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** Original-PDF einer Fassung: aus der eigenen Ablage oder von der Website der Gemeinde (öffentliche Daten, CX13). */
final class Original
{
    private const MAX_BYTES = 25 * 1024 * 1024;

    /** @return string|null null = nicht vorhanden, nicht erreichbar oder kein PDF */
    public static function read(?string $reference, ?string $url): ?string
    {
        if ($reference !== null) {
            return Ablage::read($reference);
        }

        return $url !== null && self::allowed($url) ? self::fetch($url) : null;
    }

    /** Nur öffentliche Websites, keine Adressen im eigenen Netz. */
    public static function allowed(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! is_string($host) || parse_url($url, PHP_URL_PORT) !== null || ! str_contains($host, '.')) {
            return false;
        }

        return filter_var($host, FILTER_VALIDATE_IP) === false && array_all(self::addresses($host), fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false);
    }

    /** @return list<string> IPv4 und IPv6 */
    private static function addresses(string $host): array
    {
        return array_values(array_filter([...(gethostbynamel($host) ?: []), ...array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6')], is_string(...)));
    }

    private static function fetch(string $url): ?string
    {
        try {
            $body = Http::timeout(20)->connectTimeout(5)->withOptions([
                'allow_redirects' => ['max' => 3, 'strict' => true, 'protocols' => ['https'], 'on_redirect' => function ($request, $response, $uri) use ($url): void {
                    // Weiterleitungen nur innerhalb derselben Website
                    if (self::site((string) $uri) !== self::site($url) || ! self::allowed((string) $uri)) {
                        throw new ConnectionException('Weiterleitung auf eine andere Website.');
                    }
                }],
                'progress' => function ($total, $loaded): void {
                    if (max($total, $loaded) > self::MAX_BYTES) {
                        throw new ConnectionException('Datei zu gross.');
                    }
                },
            ])->get($url)->throw()->body();
        } catch (ConnectionException|RequestException) {
            return null;
        }

        return str_starts_with($body, '%PDF-') && strlen($body) <= self::MAX_BYTES ? $body : null;
    }

    /** gemeinde.ch und www.gemeinde.ch gelten als dieselbe Website */
    private static function site(string $url): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST))) ?? '';
    }
}
