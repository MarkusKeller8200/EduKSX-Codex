<?php

namespace App\Bestand;

use RuntimeException;

/** Mitgelieferte Bestandsdaten (database/bestand, erzeugt mit tools/bestand_bauen.py). */
final class Quelle
{
    public static function path(string $file): string
    {
        return database_path("bestand/{$file}");
    }

    /** @return array<string, mixed> */
    public static function read(string $file): array
    {
        $raw = @file_get_contents(self::path($file));
        $json = $raw === false ? false : gzdecode($raw);
        if ($json === false) {
            throw new RuntimeException("Bestandsdatei «{$file}» fehlt oder ist beschädigt.");
        }
        /** @var array<string, mixed> $data */
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return $data;
    }

    /**
     * Texte eines Erlasses: je Fassung Kopf und Markdown, dazu die Unterschiede.
     *
     * @return array{fassungen: array<string, array{kopf: string, text: string}>, unterschiede: array<string, array{alt: string, neu: string, aenderungen: list<array<string, mixed>>, zusammenfassung: array<string, int>}>}
     */
    public static function texts(string $act): array
    {
        /** @var array{absaetze: list<string>, fassungen: array<string, array{kopf: string, absaetze: list<int>}>, unterschiede: array<string, array{aenderungen: list<array<string, mixed>>, zusammenfassung: array<string, int>}>} $data */
        $data = self::read("texte/{$act}.json.gz");
        $versions = [];
        foreach ($data['fassungen'] as $number => $version) {
            $versions[(string) $number] = [
                'kopf' => $version['kopf'],
                'text' => implode("\n\n", array_map(fn (int $i): string => $data['absaetze'][$i], $version['absaetze'])),
            ];
        }
        $differences = [];
        foreach ($data['unterschiede'] as $key => $difference) {
            [$old, $new] = explode('_', (string) $key, 2);
            $differences[(string) $key] = ['alt' => $old, 'neu' => $new, ...$difference];
        }

        return ['fassungen' => $versions, 'unterschiede' => $differences];
    }

    /** @return list<string> */
    public static function textKeys(): array
    {
        return array_map(fn (string $f): string => basename($f, '.json.gz'), glob(self::path('texte/*.json.gz')) ?: []);
    }
}
