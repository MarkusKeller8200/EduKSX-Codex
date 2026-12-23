<?php

namespace App\Pflege;

use App\Bestand\Felder;
use App\Support\Zeilen;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Veröffentlichter Stand der redaktionellen Inhalte als Inhaltspaket (Export, Vergleich und Pflege-API). */
final class Paket
{
    /**
     * @param  list<string>|null  $lists
     * @return array<string, mixed>
     */
    public static function export(?array $lists = null): array
    {
        $out = ['format_version' => Format::VERSION, 'research_note' => 'Export aus EduKSX-Codex', 'sources' => [], 'researched_at' => now()->toIso8601String()];
        foreach ($lists ?? array_keys(Format::TYPES) as $list) {
            $out[$list] = array_values(self::entries($list));
        }

        return $out;
    }

    /** @return array<string, mixed>|null */
    public static function entry(string $list, string $key): ?array
    {
        return self::entries($list, $key)[$key] ?? null;
    }

    /** @return array<array-key, array<string, mixed>> nach Schlüssel */
    public static function entries(string $list, ?string $key = null): array
    {
        $entries = match ($list) {
            'norm_hierarchies' => self::hierarchies($key),
            'parent_guide_topics' => self::topics($key),
            'mandatory_documents' => self::mandatory($key),
            'template_entries' => self::templates($key),
            default => self::bases($key),
        };

        return array_column(array_map(fn (array $e): array => Format::canonical($list, $e), $entries), null, Format::TYPES[$list]['key']);
    }

    /** @return Collection<int, stdClass> */
    private static function rows(string $table, string $column, ?string $key): Collection
    {
        return DB::table($table)->where('content_status', 'published')->whereNull('deleted_at')
            ->when($key !== null, fn ($q) => $q->where($column, $key))->orderBy('position')->orderBy($column)->get();
    }

    /** @return list<array<string, mixed>> */
    private static function hierarchies(?string $key): array
    {
        $rows = self::rows('norm_hierarchies', 'hierarchy_key', $key);
        $ids = $rows->pluck('id');
        $nodes = DB::table('hierarchy_nodes')->whereIn('norm_hierarchy_id', $ids)->orderBy('position')->get();
        $links = DB::table('hierarchy_node_links')->whereIn('hierarchy_node_id', $nodes->pluck('id'))->orderBy('position')->get()->groupBy('hierarchy_node_id');
        $edges = DB::table('hierarchy_edges')->whereIn('norm_hierarchy_id', $ids)->where('status', '<>', 'rejected')->orderBy('position')->get();
        $evidences = DB::table('hierarchy_edge_evidences as e')->join('legal_acts as a', 'a.id', '=', 'e.legal_act_id')
            ->whereIn('hierarchy_edge_id', $edges->pluck('id'))->orderBy('e.position')->get(['e.*', 'a.citation'])->groupBy('hierarchy_edge_id');
        $name = $nodes->pluck('node_key', 'id');
        $nodes = $nodes->groupBy('norm_hierarchy_id');
        $edges = $edges->groupBy('norm_hierarchy_id');

        return array_values($rows->map(fn (stdClass $h): array => [
            ...(array) $h,
            'levels' => Felder::phpArray($h->levels),
            'nodes' => Zeilen::of($nodes, $h->id)->map(fn (stdClass $n): array => [...(array) $n, 'links' => self::plain(Zeilen::of($links, $n->id))])->all(),
            'edges' => Zeilen::of($edges, $h->id)->map(fn (stdClass $e): array => [
                ...(array) $e, 'from_node_key' => $name[$e->from_node_id], 'to_node_key' => $name[$e->to_node_id], 'evidences' => self::plain(Zeilen::of($evidences, $e->id)),
            ])->all(),
        ])->all());
    }

    /** @return list<array<string, mixed>> */
    private static function topics(?string $key): array
    {
        $rows = self::rows('parent_guide_topics', 'topic_key', $key);
        $ids = $rows->pluck('id');
        $provisions = DB::table('parent_guide_provisions as p')->join('legal_acts as a', 'a.id', '=', 'p.legal_act_id')->whereIn('parent_guide_topic_id', $ids)
            ->orderBy('p.position')->get(['p.*', 'a.citation'])->groupBy('parent_guide_topic_id');
        $notes = DB::table('guide_topic_notes')->whereIn('parent_guide_topic_id', $ids)->whereNull('deleted_at')->orderBy('position')->get()->groupBy('parent_guide_topic_id');
        $hierarchies = DB::table('parent_guide_topic_hierarchies as t')->join('norm_hierarchies as h', 'h.id', '=', 't.norm_hierarchy_id')
            ->whereIn('parent_guide_topic_id', $ids)->orderBy('t.position')->get(['t.parent_guide_topic_id', 'h.hierarchy_key'])->groupBy('parent_guide_topic_id');

        return array_values($rows->map(fn (stdClass $t): array => [
            ...(array) $t,
            'questions' => Felder::phpArray($t->questions),
            'hierarchy_keys' => Zeilen::of($hierarchies, $t->id)->pluck('hierarchy_key')->all(),
            'provisions' => self::plain(Zeilen::of($provisions, $t->id)),
            'notes' => self::plain(Zeilen::of($notes, $t->id)),
        ])->all());
    }

    /** @return list<array<string, mixed>> */
    private static function mandatory(?string $key): array
    {
        $categories = DB::table('mandatory_document_categories')->get()->keyBy('id');

        return array_values(self::rows('mandatory_documents', 'document_key', $key)
            ->map(fn (stdClass $d): array => [...(array) $d, 'category_number' => $categories[$d->category_id]->number, 'category_title' => $categories[$d->category_id]->title])
            ->sortBy(fn (array $d): array => [$d['category_number'], $d['position']])->all());
    }

    /** @return list<array<string, mixed>> */
    private static function templates(?string $key): array
    {
        return array_values(self::rows('template_entries', 'entry_key', $key)->map(fn (stdClass $e): array => (array) $e)->sortBy(['area_number', 'position'])->all());
    }

    /** @return list<array<string, mixed>> */
    private static function bases(?string $key): array
    {
        $areas = DB::table('legal_areas')->pluck('number', 'id');

        return array_values(DB::table('legal_bases')->where('content_status', 'published')->whereNull('deleted_at')
            ->when($key !== null, fn ($q) => $q->where('number', (int) $key))->orderBy('number')->get()
            ->map(function (stdClass $b) use ($areas): array {
                $extra = Felder::json($b->extra);
                // Beschlüsse des Bildungsrats haben keine Nummer in der Gesetzessammlung
                $citation = $b->citation ?? (($extra['brb'] ?? false) ? 'Bildungsratsbeschlüsse' : null);

                return [...(array) $b, 'citation' => $citation, 'legal_area_number' => $areas[$b->legal_area_id], 'source_url' => $extra['quelle_url'] ?? null];
            })->all());
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return list<array<string, mixed>>
     */
    private static function plain(Collection $rows): array
    {
        return array_values($rows->map(fn (stdClass $r): array => (array) $r)->all());
    }
}
