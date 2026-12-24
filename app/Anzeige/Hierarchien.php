<?php

namespace App\Anzeige;

use App\Bestand\Felder;
use App\Fachlogik\Texte;
use App\Fachlogik\Textstelle;
use App\Fachlogik\Titelsuche;
use App\Support\Bereiche;
use App\Support\Zeilen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Normenhierarchien mit Belegstellen, kommunalen Beispielen und maschinellem Abgleich. */
final class Hierarchien
{
    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $texts = new Texte;
        $nodes = DB::table('hierarchy_nodes')->leftJoin('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->orderBy('hierarchy_nodes.position')
            ->get(['hierarchy_nodes.*', 'legal_acts.act_key'])->groupBy('norm_hierarchy_id');
        [$rejected, $edges] = DB::table('hierarchy_edges')->orderBy('position')->get()->partition(fn (stdClass $e): bool => $e->status === 'rejected');
        $edges = $edges->groupBy('norm_hierarchy_id');
        $rejected = $rejected->mapWithKeys(fn (stdClass $e): array => ["{$e->from_node_id}>{$e->to_node_id}" => true]);
        $evidences = DB::table('hierarchy_edge_evidences')->orderBy('position')->get()->groupBy('hierarchy_edge_id');
        $links = DB::table('hierarchy_node_links')->orderBy('position')->get()->groupBy('hierarchy_node_id');
        $counts = DB::table('act_versions')->whereNotNull('paragraph_count')->where('status', '<>', 'draft')->groupBy('legal_act_id')->selectRaw('legal_act_id, count(*) as anzahl')->pluck('anzahl', 'legal_act_id');
        $references = DB::table('act_references')->get()->groupBy('from_act_id')->map(fn (Collection $r): Collection => $r->pluck('reference_count', 'target_citation'));
        $names = DB::table('legal_acts')->whereNotNull('citation')->pluck('title', 'citation')->union(Verzeichnis::reference('erlasstitel'));
        $topics = Bereiche::get('querbezuege');

        return array_values(self::published()->map(function (stdClass $h) use ($nodes, $edges, $rejected, $evidences, $links, $counts, $references, $names, $topics, $texts): array {
            $own = Zeilen::of($nodes, $h->id);
            $shownNodes = $own->map(function (stdClass $node) use ($links, $counts, $topics): array {
                $list = Zeilen::of($links, $node->id)->map(fn (stdClass $l): array => Felder::toDisplay('hierarchy_node_links', $l))->values()->all();

                return [
                    ...Felder::toDisplay('hierarchy_nodes', $node),
                    'ls' => $node->act_key,
                    'text' => isset($counts[(string) $node->legal_act_id]),
                    'versionen' => $node->legal_act_id !== null ? (int) ($counts[$node->legal_act_id] ?? 0) : null,
                    'themen' => $topics[(string) $node->citation] ?? [],
                    // nur wo vorgesehen: die Anzeige unterscheidet «keine Beispiele gefunden» von «führt keine»
                    ...($list === [] ? [] : ['liste' => $list]),
                    ...($node->match_pattern === null ? [] : ['beispiele' => self::examples($node->match_pattern, $node->exclusion_pattern)]),
                ];
            })->values()->all();
            $byId = $own->keyBy('id');
            $shownEdges = Zeilen::of($edges, $h->id)->map(fn (stdClass $e): array => self::edge($e, $byId, Zeilen::of($evidences, $e->id), $references, $texts))->all();

            return [
                ...Felder::toDisplay('norm_hierarchies', $h),
                'fassung' => $h->current_version_number,
                'knoten' => $shownNodes,
                ...self::comparison($own, array_values($shownEdges), $rejected, $references, $names, $texts),
            ];
        })->all());
    }

    /**
     * Maschinelle Vorschläge eines Themas, nur für die Redaktion (CX22, CDX-P-06).
     *
     * @return list<array{von: string, nach: string, art: string, stelle: string, verweise: int, text: string}>
     */
    public static function suggestions(string $key): array
    {
        return array_find(Bereiche::get('hierarchien_redaktion'), fn (array $h): bool => $h['id'] === $key)['vorschlaege'] ?? [];
    }

    /**
     * Themen je Fundstelle: in welchen Hierarchien kommt ein Erlass vor.
     *
     * @return array<string, list<array{string, string}>>
     */
    public static function topics(): array
    {
        $out = [];
        $citations = DB::table('hierarchy_nodes')->whereNotNull('citation')->where('citation', '<>', 'kommunal')->orderBy('position')->get(['norm_hierarchy_id', 'citation'])->groupBy('norm_hierarchy_id');
        foreach (self::published() as $h) {
            foreach (Zeilen::of($citations, $h->id)->pluck('citation')->unique() as $citation) {
                $out[$citation][] = [$h->hierarchy_key, $h->title];
            }
        }

        return $out;
    }

    /** @return Collection<int, stdClass> */
    private static function published(): Collection
    {
        return DB::table('norm_hierarchies')->where('content_status', 'published')->whereNull('deleted_at')->orderBy('position')->orderBy('title')->get();
    }

    /** @return list<array<string, mixed>> */
    public static function examples(?string $pattern, ?string $exclusion): array
    {
        if ($pattern === null) {
            return [];
        }
        $out = [];
        /** @var array{org: string, orgname: string, typ: string, titel: string, url: string|null} $d */
        foreach (Bereiche::get('dokumente') as $d) {
            $title = Titelsuche::normalize($d['titel']);
            if (Titelsuche::isDecision($title) || ! Titelsuche::found($pattern, $title) || Titelsuche::found($exclusion, $title)) {
                continue;
            }
            $out["{$d['org']}:".mb_substr($title, -30)] ??= ['org' => $d['org'], 'orgname' => $d['orgname'], 'typ' => $d['typ'], 'titel' => $d['titel'], 'url' => $d['url']];
        }

        return array_values($out);
    }

    /**
     * @param  Collection<array-key, stdClass>  $nodes
     * @param  Collection<int, stdClass>  $evidences
     * @param  Collection<array-key, Collection<array-key, mixed>>  $references
     * @return array<string, mixed>
     */
    private static function edge(stdClass $edge, Collection $nodes, Collection $evidences, Collection $references, Texte $texts): array
    {
        $from = $nodes[$edge->from_node_id];
        $to = $nodes[$edge->to_node_id];
        $found = [];
        foreach ($evidences as $evidence) {
            $text = $texts->latest($evidence->legal_act_id);
            $excerpt = $text === null ? '' : Textstelle::text($text['text'], $evidence->location);
            if ($text !== null && $excerpt !== '') {
                $found[] = ['fundstelle' => $text['fundstelle'], 'stelle' => $evidence->position === 0 ? Textstelle::label($evidence->location, $text['key']) : $evidence->location, 'text' => $excerpt];
            }
        }
        $extra = Felder::json($edge->extra);
        $main = $extra['beleg'] ?? null;

        return [
            'id' => $edge->id, 'von' => $from->node_key, 'nach' => $to->node_key, 'art' => $edge->relation, 'linie' => $edge->relation_type,
            'beleg' => $main ?? ($found[0] ?? null),
            'weitere_belege' => $main !== null ? $found : array_slice($found, 1),
            'verweise' => $from->legal_act_id !== null && $texts->latest($from->legal_act_id) !== null ? (int) ($references->get($from->legal_act_id)?->get($to->citation) ?? 0) : null,
        ];
    }

    /**
     * Verbindungen von Hand mit Ingress, Vollzugsbestimmung und Fussnoten der geltenden Fassung vergleichen.
     *
     * @param  Collection<int, stdClass>  $nodes
     * @param  list<array<string, mixed>>  $edges
     * @param  Collection<string, bool>  $rejected  abgelehnte Vorschläge «ID von>ID nach»
     * @param  Collection<array-key, Collection<array-key, mixed>>  $references
     * @param  Collection<array-key, mixed>  $names
     * @return array{kanten: list<array<string, mixed>>, vorschlaege: list<array<string, mixed>>, fehlende_erlasse: list<array<string, mixed>>}
     */
    private static function comparison(Collection $nodes, array $edges, Collection $rejected, Collection $references, Collection $names, Texte $texts): array
    {
        $byCitation = $nodes->groupBy('citation');
        $index = [];
        foreach ($edges as $i => $edge) {
            $index["{$edge['von']}>{$edge['nach']}"] = $i;
        }
        $suggestions = [];
        $missing = [];
        $withText = [];
        foreach ($nodes as $node) {
            $text = $node->legal_act_id === null ? null : $texts->latest($node->legal_act_id);
            if ($text === null) {
                continue;
            }
            $withText[$node->node_key] = true;
            $bases = Textstelle::bases($text['text'], str_starts_with($text['key'], 'sr-'));
            $counted = $references->get($node->legal_act_id) ?? new Collection;
            foreach (array_unique([...array_keys($bases), ...$counted->keys()->all()]) as $target) {
                if ($target === $node->citation) {
                    continue;
                }
                $basis = $bases[$target] ?? ['art' => 'verweist auf', 'stelle' => 'Fussnoten', 'text' => ''];
                $count = (int) ($counted[$target] ?? 0);
                $targets = $byCitation->get($target, collect())->where('node_key', '<>', $node->node_key);
                foreach ($targets as $other) {
                    $edge = $index["{$node->node_key}>{$other->node_key}"] ?? null;
                    if ($edge !== null) {
                        $edges[$edge]['maschinell'] = ['art' => $basis['art'], 'stelle' => $basis['stelle'], 'verweise' => $count];
                    } elseif (! isset($rejected["{$node->id}>{$other->id}"]) && ! isset($index["{$other->node_key}>{$node->node_key}"]) && (isset($bases[$target]) || $count >= 2)) {
                        $suggestions[] = ['von' => $node->node_key, 'nach' => $other->node_key, 'art' => $basis['art'], 'stelle' => $basis['stelle'], 'verweise' => $count, 'text' => $basis['text']];
                    }
                }
                if ($targets->isEmpty() && (isset($bases[$target]) || $count >= 3)) {
                    $missing[] = ['von' => $node->node_key, 'ziel' => $target, 'art' => $basis['art'], 'verweise' => $count, 'titel' => $names[$target] ?? ''];
                }
            }
        }
        $citation = $nodes->pluck('citation', 'node_key');
        foreach ($edges as $i => $edge) {
            $edges[$i]['status'] = isset($edge['maschinell']) ? 'bestaetigt'
                : ($citation[$edge['von']] !== 'kommunal' && isset($withText[$edge['von']]) ? 'nur_hand' : 'kommunal_oder_ohne_text');
        }
        usort($missing, fn (array $a, array $b): int => $b['verweise'] <=> $a['verweise']);

        return ['kanten' => $edges, 'vorschlaege' => $suggestions, 'fehlende_erlasse' => array_slice($missing, 0, 12)];
    }
}
