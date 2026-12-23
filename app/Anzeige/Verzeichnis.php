<?php

namespace App\Anzeige;

use App\Bestand\Felder;
use App\Support\Bereiche;
use App\Support\Zeilen;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Gemeinden, Schulgemeinden, Standorte und Stammangaben. */
final class Verzeichnis
{
    /** @return list<array<string, mixed>> */
    public static function municipalities(): array
    {
        return array_values(DB::table('municipalities')->orderBy('position')->orderBy('name')->get()->map(function (stdClass $row): array {
            return ['verwaltungen' => [], ...Felder::toDisplay('municipalities', $row), 'schultraeger' => ['primar' => $row->primary_school_provider, 'sek' => $row->secondary_school_provider]];
        })->all());
    }

    /** @return list<array<string, mixed>> */
    public static function communities(): array
    {
        $members = DB::table('school_community_members')->join('municipalities', 'municipalities.id', '=', 'municipality_id')
            ->orderBy('school_community_members.position')->orderBy('municipalities.name')->get(['school_community_id', 'municipalities.name', 'is_confirmed'])->groupBy('school_community_id');

        return array_values(DB::table('school_communities')->orderBy('position')->orderBy('name')->get()->map(function (stdClass $row) use ($members): array {
            $own = Zeilen::of($members, $row->id);

            return [
                'verwaltungen' => [],
                ...Felder::toDisplay('school_communities', $row),
                'kuerzel' => implode('-', array_filter([$row->community_kind, $row->school_level])),
                'mitglieder' => $own->where('is_confirmed', true)->pluck('name')->values()->all(),
                'mitglieder_unsicher' => $own->where('is_confirmed', false)->pluck('name')->values()->all(),
            ];
        })->all());
    }

    /** @return list<array<string, mixed>> */
    public static function administrations(): array
    {
        return self::siteRows(true, fn (stdClass $row): array => [
            'websites' => $row->website_url !== null ? [$row->website_url] : [],
            ...Felder::toDisplay('school_sites', $row, ['titel' => ['name', 's'], 'standort_art' => ['site_type', 'verwaltung'], 'abweichung_m' => ['position_accuracy_m', 'i']]),
            'egid' => $row->egid !== null ? (string) $row->egid : null,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public static function sites(): array
    {
        return self::siteRows(false, fn (stdClass $row): array => Felder::toDisplay('school_sites', $row, [
            'name' => ['name', 's'], 'quelle' => ['source', 's'], 'kategorie' => ['site_type', 'anlage'], 'website' => ['website_url', 's'],
        ]));
    }

    /**
     * @param  callable(stdClass): array<string, mixed>  $map
     * @return list<array<string, mixed>>
     */
    private static function siteRows(bool $main, callable $map): array
    {
        return array_values(DB::table('school_sites')->where('is_main_administration', $main)->where('is_active', true)->whereNull('deleted_at')
            ->orderBy('position')->orderBy('name')->get()->map(function (stdClass $row) use ($map): array {
                $address = $row->street !== null ? [$row->street, trim("{$row->postal_code} {$row->locality}")] : [];

                return ['adresse' => $address, ...$map($row), 'id' => explode('#', $row->site_key)[0]];
            })->all());
    }

    /**
     * Stammangaben und Anzahlen für Menü und Rahmen.
     *
     * @return array<string, mixed>
     */
    public static function base(): array
    {
        $names = ['bezirke', 'leitfaden', 'arten', 'gemeindearten', 'schulstufen', 'gemeindeamt_eckwerte'];
        $standing = self::reference('stand');

        return [
            ...array_combine($names, array_map(self::reference(...), $names)),
            'stand' => $standing['stand'] ?? '', 'quelle_sg' => $standing['quelle_sg'] ?? '',
            'zahlen' => [
                'rechtsgrundlagen' => count(Bereiche::get('rechtsgrundlagen')['eintraege']),
                'hierarchien' => count(Bereiche::get('hierarchien')),
                'texte' => count(Bereiche::get('texte')['erlasse']),
                'aenderungen' => count(Bereiche::get('monitoring')['aenderungen']),
                'praxisthemen' => count(Bereiche::get('praxisthemen')),
                'elternwegweiser' => count(Bereiche::get('elternwegweiser')),
                'verwaltungen' => count(Bereiche::get('verwaltungen')),
                'pflicht' => array_sum(array_map(fn (array $k): int => count($k['eintraege']), Bereiche::get('pflichtkatalog')['kategorien'])),
            ],
        ];
    }

    /** @return array<array-key, mixed> */
    public static function reference(string $key): array
    {
        $value = DB::table('reference_data')->where('data_key', $key)->value('value');

        return Felder::json($value);
    }
}
