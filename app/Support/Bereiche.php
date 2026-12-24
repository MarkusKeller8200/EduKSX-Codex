<?php

namespace App\Support;

use App\Anzeige\Dokumente;
use App\Anzeige\Hierarchien;
use App\Anzeige\Matrix;
use App\Anzeige\Recht;
use App\Anzeige\Verzeichnis;
use App\Anzeige\Wegweiser;
use App\Fachlogik\Rechtsaenderung;
use App\Sammlung\Muster;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Bereiche der Anzeige mit den Schlüsseln des Prototyps (`D.gemeinden`, `D.hierarchien` …), aus den Tabellen aufgebaut und
 * bis zur nächsten Änderung zwischengespeichert. Jede Änderung an Inhalten ruft flush() auf (App\Models\Inhalt).
 */
final class Bereiche
{
    private const REVISION = 'codex:stand';

    /** @var array<string, array<array-key, mixed>> */
    private static array $loaded = [];

    /** @return array<array-key, mixed> */
    public static function get(string $name): array
    {
        $day = now()->toDateString();   // «künftig» und «geltend» hängen vom Tag ab
        $key = 'codex:'.self::revision().":{$day}:{$name}";

        return self::$loaded[$key] ??= Cache::remember($key, now()->addDay(), fn (): array => self::build($name));
    }

    /** Stand der Inhalte; ändert sich mit jeder Änderung (auch ETag der Schnittstelle). */
    public static function revision(): string
    {
        return (string) Cache::rememberForever(self::REVISION, fn (): string => bin2hex(random_bytes(6)));
    }

    public static function flush(): void
    {
        self::$loaded = [];
        Muster::forget();
        Cache::forever(self::REVISION, bin2hex(random_bytes(6)));
    }

    /** @return array<array-key, mixed> */
    private static function build(string $name): array
    {
        return match ($name) {
            'gemeinden' => Verzeichnis::municipalities(),
            'schulgemeinden' => Verzeichnis::communities(),
            'verwaltungen' => Verzeichnis::administrations(),
            'anlagen' => Verzeichnis::sites(),
            'organisationen' => Dokumente::publishers(),
            'dokumente' => Dokumente::flat(),
            'rechtsgrundlagen' => Recht::bases(),
            'texte' => Recht::texts(),
            // Maschinelle Vorschläge sieht nur die Redaktion (CX22): 'hierarchien' geht an alle, 'hierarchien_redaktion' nie ohne Prüfung des Rechts
            'hierarchien' => array_map(fn (array $h): array => array_diff_key($h, ['vorschlaege' => true]), self::get('hierarchien_redaktion')),
            'hierarchien_redaktion' => Hierarchien::all(),
            'querbezuege' => Hierarchien::topics(),
            'pflichtkatalog' => Matrix::catalogue(),
            'matrix' => Matrix::all(),
            'elternwegweiser' => Wegweiser::topics('parents'),
            'muster' => Muster::comparison(),
            'praxisthemen' => Wegweiser::topics('school_leaders'),
            'monitoring' => app(Rechtsaenderung::class)->all(),
            // Zusammengestellt für die Oberfläche (resources/js/lib/bestand.ts)
            'grund' => Verzeichnis::base(),
            'schulstandorte' => [...self::get('standorte'), 'verwaltungen' => self::get('verwaltungen'), 'anlagen' => self::get('anlagen'), 'schultraegerkarte' => self::get('schultraegerkarte')],
            'stand', 'bezirke', 'leitfaden', 'arten', 'gemeindearten', 'schulstufen', 'gemeindeamt_eckwerte', 'standorte', 'schultraegerkarte' => Verzeichnis::reference($name),
            default => throw new InvalidArgumentException("Unbekannter Bereich «{$name}»."),
        };
    }
}
