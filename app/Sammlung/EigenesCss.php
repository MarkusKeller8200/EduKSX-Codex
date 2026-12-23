<?php

namespace App\Sammlung;

/**
 * Eigenes CSS einer Gemeinde für die Einbettung (CX4): beim Speichern geprüft. Es wirkt nur im Baustein auf ihrer Website.
 * Verboten ist alles, was fremde Inhalte lädt oder Code ausführt; schwacher Kontrast ergibt nur einen Hinweis.
 */
final class EigenesCss
{
    public const MAX_BYTES = 50 * 1024;

    /** @return list<string> Fehler; leer = darf gespeichert werden */
    public static function errors(string $css, ?string $website): array
    {
        if (strlen($css) > self::MAX_BYTES) {
            return ['Das CSS ist grösser als '.intdiv(self::MAX_BYTES, 1024).' KB.'];
        }
        // So wie der Browser lesen: Kommentare weg, Maskierungen aufgelöst
        $plain = strtolower(self::unescape((string) preg_replace('~/\*.*?(\*/|\z)~s', '', $css)));
        $errors = [];
        if (str_contains($plain, '@import')) {
            $errors[] = '«@import» ist nicht erlaubt.';
        }
        if (preg_match('~expression\s*\(|behavior\s*:|-moz-binding|javascript\s*:|</?\s*style|<!--~', $plain) === 1) {
            $errors[] = 'Das CSS enthält ausführbare Anweisungen.';
        }
        if (preg_match('~(?:image-set|(?<![\w-])image|(?<![\w-])src)\s*\(~', $plain) === 1) {
            $errors[] = 'Bilder bitte mit «url()» angeben.';
        }
        $hosts = array_filter([self::host($website), self::host((string) config('app.url'))]);
        preg_match_all('~url\s*\(\s*(["\']?)(.*?)\1\s*\)~s', $plain, $found);
        if (substr_count($plain, 'url(') > count($found[2]) || preg_match('~url\s+\(~', $plain) === 1) {
            $errors[] = 'Eine Angabe «url()» ist unvollständig.';
        }
        foreach ($found[2] as $url) {
            $url = trim($url);
            if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! in_array(self::host($url), $hosts, true)) {
                $errors[] = "Adresse «{$url}»: erlaubt sind nur https-Adressen der eigenen Website und des Codex.";
            }
        }
        if (substr_count($plain, '{') !== substr_count($plain, '}')) {
            $errors[] = 'Die geschweiften Klammern gehen nicht auf.';
        }

        return array_values(array_unique($errors));
    }

    /**
     * Regeln mit Text- und Hintergrundfarbe unter 4.5:1 (WCAG 2.1 AA).
     *
     * @return list<string>
     */
    public static function warnings(string $css): array
    {
        $out = [];
        preg_match_all('~([^{}]+)\{([^{}]*)\}~', (string) preg_replace('~/\*.*?\*/~s', '', $css), $rules, PREG_SET_ORDER);
        foreach ($rules as [, $selector, $body]) {
            $text = self::color($body, 'color|--cx-text|--cx-auf-primary');
            $ground = self::color($body, 'background(?:-color)?|--cx-surface|--cx-primary');
            if ($text !== null && $ground !== null && ($ratio = self::contrast($text, $ground)) < 4.5) {
                $out[] = sprintf('«%s»: Kontrast %.1f:1, nötig sind 4.5:1.', trim($selector), $ratio);
            }
        }

        return $out;
    }

    private static function unescape(string $css): string
    {
        $css = (string) preg_replace_callback('~\\\\([0-9a-f]{1,6})\s?~i', fn (array $m): string => mb_chr((int) hexdec($m[1]), 'UTF-8') ?: '', $css);

        return str_replace('\\', '', $css);
    }

    /** gemeinde.ch und www.gemeinde.ch gelten als dieselbe Website */
    private static function host(?string $url): string
    {
        return (string) preg_replace('/^www\./', '', strtolower((string) parse_url((string) $url, PHP_URL_HOST)));
    }

    /** @return array{int, int, int}|null */
    private static function color(string $body, string $property): ?array
    {
        if (preg_match("~(?:^|[;\\s])(?:{$property})\\s*:\\s*#([0-9a-f]{3}|[0-9a-f]{6})\\b~i", $body, $m) !== 1) {
            return null;
        }
        $hex = strlen($m[1]) === 3 ? (string) preg_replace('~(.)~', '$1$1', $m[1]) : $m[1];

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }

    /**
     * @param  array{int, int, int}  $a
     * @param  array{int, int, int}  $b
     */
    private static function contrast(array $a, array $b): float
    {
        $light = function (array $rgb): float {
            [$r, $g, $b] = array_map(fn (int $c): float => ($v = $c / 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $rgb);

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $values = [$light($a), $light($b)];

        return (max($values) + 0.05) / (min($values) + 0.05);
    }
}
