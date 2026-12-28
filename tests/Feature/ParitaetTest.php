<?php

namespace Tests\Feature;

use App\Bestand\Ergaenzung;
use App\Bestand\Quelle;
use App\Support\Bereiche;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BestandTestCase;

/**
 * Die Anzeige aus der Datenbank entspricht dem Prototyp: Jeder Bereich wird aus den Tabellen aufgebaut (samt Berechnungen)
 * und mit den übernommenen Daten verglichen. Fehlende, leere und falsche Werte gelten als gleich.
 */
class ParitaetTest extends BestandTestCase
{
    /** @var array<string, mixed>|null */
    private static ?array $source = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-22 12:00:00');
        // Der Prototyp kannte die Dokumente aus #98 noch nicht
        DB::table('mandatory_documents')->whereIn('document_key', Ergaenzung::keys())->delete();
        Bereiche::flush();
    }

    /** @return array<string, array{string, string}> */
    public static function slices(): array
    {
        return array_combine($n = [
            'gemeinden', 'schulgemeinden', 'organisationen', 'matrix', 'rechtsgrundlagen', 'pflichtkatalog', 'elternwegweiser', 'praxisthemen', 'texte', 'monitoring',
            'leitfaden', 'arten', 'gemeindearten', 'schulstufen', 'gemeindeamt_eckwerte', 'bezirke',
        ], array_map(fn (string $s): array => [$s, $s], $n)) + [
            'hierarchien' => ['hierarchien_redaktion', 'hierarchien'],   // samt Vorschlägen, die nur die Redaktion sieht
            'verwaltungen' => ['verwaltungen', 'standorte.verwaltungen'], 'anlagen' => ['anlagen', 'standorte.anlagen'], 'schultraegerkarte' => ['schultraegerkarte', 'standorte.schultraegerkarte'],
        ];
    }

    #[DataProvider('slices')]
    public function test_bereich_entspricht_dem_prototyp(string $slice, string $path): void
    {
        self::$source ??= Quelle::read('codex.json.gz');
        $differences = [];
        self::compare(data_get(self::$source, $path), json_decode((string) json_encode(Bereiche::get($slice)), true), $slice, $differences);

        $this->assertSame([], array_slice($differences, 0, 12), count($differences).' Abweichungen');
    }

    /** @param  list<string>  $differences */
    private static function compare(mixed $expected, mixed $actual, string $path, array &$differences): void
    {
        // Logos werden nicht übernommen; doppelte Schlüssel tragen einen Zähler («#2»)
        if (preg_match('/^organisationen\.\d+\.theme\.logo$/', $path) === 1) {
            return;
        }
        if (is_string($actual) && str_ends_with($path, '.vid')) {
            $actual = preg_replace('/#\d+$/', '', $actual);
        }
        // Reihenfolge bei gleich vielen Verweisen ist im Prototyp zufällig
        if (is_array($expected) && is_array($actual) && preg_match('/\.(fehlende_erlasse|vorschlaege)$/', $path) === 1) {
            $order = fn (array $a, array $b): int => [-$a['verweise'], $a['von'], $a['ziel'] ?? $a['nach']] <=> [-$b['verweise'], $b['von'], $b['ziel'] ?? $b['nach']];
            usort($expected, $order);
            usort($actual, $order);
        }
        if (is_array($expected) && is_array($actual)) {
            if (array_is_list($expected) && array_is_list($actual) && count($expected) !== count($actual)) {
                $differences[] = "{$path}: ".count($expected).' statt '.count($actual).' Einträge';

                return;
            }
            foreach ($expected as $key => $value) {
                self::compare($value, $actual[$key] ?? null, "{$path}.{$key}", $differences);
            }

            return;
        }
        $empty = fn (mixed $v): bool => $v === null || $v === false || $v === '' || $v === [];
        if ($empty($expected) && $empty($actual)) {
            return;
        }
        if ($expected !== $actual && ! (is_numeric($expected) && is_numeric($actual) && (float) $expected === (float) $actual)) {
            $differences[] = $path.': '.mb_substr((string) json_encode($expected, JSON_UNESCAPED_UNICODE), 0, 160).' ⟶ '.mb_substr((string) json_encode($actual, JSON_UNESCAPED_UNICODE), 0, 160);
        }
    }
}
