<?php

namespace App\Fachlogik;

use App\Bestand\Felder;
use App\Support\Bereiche;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Rechtsänderungen: je Erlass der Unterschied der zwei jüngsten Fassungen, den Stellen zugeordnet. Reine Umbrüche der
 * PDF-Umwandlung zählen nicht. Daraus folgen betroffene Verbindungen, Rechtsstellen und kommunale Dokumente.
 */
final class Rechtsaenderung
{
    /** @return array{hinweis: mixed, aenderungen: list<array<string, mixed>>} */
    public function all(): array
    {
        $out = [];
        $hierarchies = Bereiche::get('hierarchien');
        $guides = Bereiche::get('elternwegweiser');
        foreach (Bereiche::get('texte')['erlasse'] ?? [] as $key => $act) {
            $versions = $act['fassungen'];
            if (count($versions) < 2) {
                continue;
            }
            [$old, $new] = [$versions[count($versions) - 2], $versions[count($versions) - 1]];
            $change = $this->locate((string) $key, (string) $old['nachtrag'], (string) $new['nachtrag']);
            if ($change === null || $change['stellen'] === []) {
                continue;
            }
            $out[] = [
                'nr' => (string) $key, 'fundstelle' => $act['fundstelle'], 'titel' => $act['titel'], 'von' => $old['nachtrag'], 'nach' => $new['nachtrag'], 'datum' => $new['veroeffentlicht'],
                'stellen' => $change['stellen'], 'kosmetisch' => $change['kosmetisch'],
                ...$this->affected((string) $act['fundstelle'], array_column($change['stellen'], 'stelle'), $change['absaetze'], $hierarchies, $guides),
            ];
        }
        usort($out, fn (array $a, array $b): int => strcmp((string) Felder::isoDate((string) $b['datum']), (string) Felder::isoDate((string) $a['datum'])));

        return ['hinweis' => Bereiche::get('stand')['monitoring_hinweis'] ?? null, 'aenderungen' => $out];
    }

    /** Geänderte Stellen und Prüfaufträge zu allen Unterschieden speichern (nach Import oder neuer Fassung). */
    public function storeAll(): void
    {
        foreach (DB::table('act_version_differences')->join('act_versions as n', 'n.id', '=', 'new_version_id')->join('act_versions as o', 'o.id', '=', 'old_version_id')
            ->join('legal_acts', 'legal_acts.id', '=', 'n.legal_act_id')->get(['act_version_differences.id', 'act_key', 'o.supplement_number as old', 'n.supplement_number as new']) as $row) {
            $change = $this->locate($row->act_key, (string) $row->old, (string) $row->new);
            if ($change !== null) {
                DB::table('act_version_differences')->where('id', $row->id)->update([
                    'changed_locations' => Felder::pgArray(array_column($change['stellen'], 'stelle')), 'cosmetic_count' => $change['kosmetisch'],
                ]);
            }
        }
    }

    /**
     * Prüfaufträge für kommunale Dokumente, deren Belegstelle sich geändert hat (bestehende bleiben).
     *
     * @return int neue Aufträge
     */
    public function createReviews(): int
    {
        $created = 0;
        $differences = DB::table('act_version_differences')->join('act_versions', 'act_versions.id', '=', 'new_version_id')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')
            ->get(['act_version_differences.id', 'act_key', 'supplement_number'])->mapWithKeys(fn (stdClass $d): array => ["{$d->act_key}:{$d->supplement_number}" => $d->id]);
        $acts = array_column(Bereiche::get('dokumente'), null, 'vid');
        $ids = DB::table('legal_acts')->join('publishers', 'publishers.id', '=', 'publisher_id')->get(['legal_acts.id', 'act_key', 'publisher_id'])->keyBy('act_key');
        foreach ($this->all()['aenderungen'] as $change) {
            $difference = $differences["{$change['nr']}:{$change['nach']}"] ?? null;
            foreach ($change['dokumente'] as $document) {
                $key = array_find_key($acts, fn (array $a): bool => $a['org'] === $document['org'] && $a['titel'] === $document['titel'] && $a['url'] === $document['url']);
                if ($difference === null || $key === null) {
                    continue;
                }
                $created += DB::table('change_review_items')->insertOrIgnore([
                    'id' => (string) Str::uuid7(), 'difference_id' => $difference, 'publisher_id' => $ids[$key]->publisher_id, 'legal_act_id' => $ids[$key]->id,
                    'changed_locations' => Felder::pgArray($document['stellen']), 'grade' => 'evidence_changed', 'status' => 'open',
                ]);
            }
        }

        return $created;
    }

    /** @return array{stellen: list<array{stelle: string, aenderungen: list<array{op: string, text: string}>}>, kosmetisch: int, absaetze: list<string>}|null */
    public function locate(string $act, string $old, string $new): ?array
    {
        $row = DB::table('act_version_differences')->join('act_versions as n', 'n.id', '=', 'new_version_id')->join('act_versions as o', 'o.id', '=', 'old_version_id')
            ->join('legal_acts', 'legal_acts.id', '=', 'n.legal_act_id')->where('act_key', $act)->where('o.supplement_number', $old)->where('n.supplement_number', $new)
            ->first(['changes', 'n.text_markdown']);
        if ($row === null) {
            return null;
        }
        /** @var list<array<string, mixed>> $changes */
        $changes = Felder::json($row->changes);
        $paragraphs = Textstelle::paragraphs((string) $row->text_markdown);
        $locations = Textstelle::locations($paragraphs);

        // verschobene oder neu umbrochene Absätze (gleiche Zeichen) heben sich gegenseitig auf
        $added = [];
        foreach ($changes as $i => $change) {
            if ($change['op'] === '+' && isset($paragraphs[$change['i']])) {
                $added[Textstelle::signature($paragraphs[$change['i']])][] = $i;
            }
        }
        $cancelled = [];
        foreach ($changes as $i => $change) {
            if ($change['op'] === '-') {
                $signature = Textstelle::signature((string) $change['text']);
                $other = isset($added[$signature]) ? array_pop($added[$signature]) : null;
                if ($other !== null) {
                    $cancelled[$i] = $cancelled[$other] = true;
                }
            }
        }

        $byLocation = [];
        $cosmetic = count($cancelled);
        $note = function (string $location, string $op, string $text) use (&$byLocation): void {
            $byLocation[$location][] = ['op' => $op, 'text' => mb_substr(Textstelle::withoutNotes($text), 0, 240)];
        };
        foreach ($changes as $i => $change) {
            if (isset($cancelled[$i]) || $change['op'] === '-' || ! isset($locations[$change['i']])) {
                continue;
            }
            $location = $locations[$change['i']];
            if ($change['op'] === '+') {
                $note($location, 'neu', $paragraphs[$change['i']]);

                continue;
            }
            $join = fn (string $op): string => implode(' ', array_column(array_filter($change['teile'], fn (array $p): bool => $p[0] === $op), 1));
            [$gone, $come] = [$join('-'), $join('+')];
            if (Textstelle::signature($gone) === Textstelle::signature($come)) {
                $cosmetic++;

                continue;
            }
            $note($location, 'geändert', ($come !== '' ? "neu: {$come}" : '').($gone !== '' ? " · gestrichen: {$gone}" : ''));
        }
        foreach ($changes as $i => $change) {
            if ($change['op'] === '-' && ! isset($cancelled[$i])) {
                $at = max(0, min((int) $change['vor'], count($locations)) - 1);
                $note($locations[$at] ?? 'Ingress', 'gestrichen', (string) $change['text']);
            }
        }

        return [
            'stellen' => array_map(fn (string $location): array => ['stelle' => $location, 'aenderungen' => $byLocation[$location]], array_map(strval(...), array_keys($byLocation))),
            'kosmetisch' => $cosmetic, 'absaetze' => $paragraphs,
        ];
    }

    /**
     * @param  list<string>  $changed
     * @param  list<string>  $paragraphs
     * @param  array<array-key, mixed>  $hierarchies
     * @param  array<array-key, mixed>  $guides
     * @return array{kanten: list<array<string, mixed>>, eltern: list<array<string, mixed>>, dokumente: list<array<string, mixed>>, kenntnis: array<string, int>}
     */
    private function affected(string $citation, array $changed, array $paragraphs, array $hierarchies, array $guides): array
    {
        $locations = Textstelle::locations($paragraphs);
        $hit = function (array $evidence) use ($citation, $changed, $paragraphs, $locations): bool {
            if ($evidence['fundstelle'] !== $citation || $evidence['stelle'] === '') {
                return false;
            }
            $location = $evidence['stelle'];
            if (str_starts_with($location, 'suche:')) {
                $at = array_find_key($paragraphs, fn (string $p): bool => str_contains($p, mb_substr(trim(substr($location, 6)), 0, 40)));
                $location = $at === null ? null : $locations[$at];
            }

            return in_array($location, $changed, true);
        };
        $edges = [];
        $documents = [];
        $informed = [];
        foreach ($hierarchies as $h) {
            $nodes = array_column($h['knoten'], null, 'id');
            foreach ($h['kanten'] as $edge) {
                $hits = array_column(array_filter([...($edge['beleg'] !== null ? [$edge['beleg']] : []), ...$edge['weitere_belege']], $hit), 'stelle');
                [$from, $to] = [$nodes[$edge['von']], $nodes[$edge['nach']]];
                if ($hits !== []) {
                    $edges[] = ['thema' => $h['id'], 'thema_titel' => $h['kurz'], 'von' => $from['titel'], 'nach' => $to['titel'], 'art' => $edge['art'], 'stellen' => $hits];
                }
                if ($from['fundstelle'] !== 'kommunal') {
                    continue;
                }
                foreach ($from['beispiele'] ?? [] as $example) {
                    if ($hits !== []) {
                        $documents["{$example['org']}|{$example['titel']}|{$h['id']}"] ??= ['org' => $example['org'], 'orgname' => $example['orgname'], 'titel' => $example['titel'],
                            'url' => $example['url'], 'thema' => $h['id'], 'thema_titel' => $h['kurz'], 'stellen' => $hits];
                    } elseif ($to['fundstelle'] === $citation) {
                        $informed[$example['org']][$example['titel']] = true;
                    }
                }
            }
        }
        $provisions = [];
        foreach ($guides as $topic) {
            foreach (array_filter($topic['stellen'], $hit) as $place) {
                $provisions[] = ['id' => $topic['id'], 'titel' => $topic['titel'], 'stelle' => $place['stelle']];
            }
        }

        return ['kanten' => $edges, 'eltern' => $provisions, 'dokumente' => array_values($documents), 'kenntnis' => array_map(count(...), $informed)];
    }
}
