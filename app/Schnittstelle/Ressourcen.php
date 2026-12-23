<?php

namespace App\Schnittstelle;

use App\Bestand\Felder;
use App\Fachlogik\Titelsuche;
use App\Pflege\Paket;
use App\Sammlung\Erlasse;
use App\Support\Zeilen;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Lesbare Tabellen der Schnittstelle: Schema, erlaubte Filter und Sortierung, dazu berechnete Felder je Seite der Liste. */
final class Ressourcen
{
    /** @var array<string, array{table: string, schema: string, filters: list<string>, sort: list<string>, default: string, search?: string}> */
    public const ALL = [
        'municipalities' => ['table' => 'municipalities', 'schema' => 'Municipality', 'filters' => ['district', 'capture_status'], 'sort' => ['name', 'district', 'bfs_number'], 'default' => 'name', 'search' => 'name'],
        'school-communities' => ['table' => 'school_communities', 'schema' => 'SchoolCommunity', 'filters' => ['district', 'community_type'], 'sort' => ['name', 'district'], 'default' => 'name'],
        'school-sites' => ['table' => 'school_sites', 'schema' => 'SchoolSite', 'filters' => ['school_community_id', 'municipality_id', 'site_type', 'vsa_code'], 'sort' => ['name', 'locality'], 'default' => 'name', 'search' => 'name'],
        'publishers' => ['table' => 'publishers', 'schema' => 'Publisher', 'filters' => ['level', 'district'], 'sort' => ['name', 'level', 'district'], 'default' => 'name'],
        'sections' => ['table' => 'sections', 'schema' => 'Section', 'filters' => ['publisher_id', 'parent_id'], 'sort' => ['position', 'title'], 'default' => 'position'],
        'legal-acts' => ['table' => 'legal_acts', 'schema' => 'LegalAct', 'filters' => ['publisher_id', 'section_id', 'act_type', 'citation'], 'sort' => ['title', 'citation', 'updated_at'], 'default' => 'title', 'search' => 'title'],
        'legal-bases' => ['table' => 'legal_bases', 'schema' => 'LegalBasis', 'filters' => ['legal_area_id'], 'sort' => ['number', 'title'], 'default' => 'number'],
        'publication-sources' => ['table' => 'publication_sources', 'schema' => 'PublicationSource', 'filters' => ['level', 'priority'], 'sort' => ['name', 'level'], 'default' => 'name'],
        'norm-hierarchies' => ['table' => 'norm_hierarchies', 'schema' => 'NormHierarchy', 'filters' => ['hierarchy_group'], 'sort' => ['position', 'title'], 'default' => 'position'],
        'mandatory-documents' => ['table' => 'mandatory_documents', 'schema' => 'MandatoryDocument', 'filters' => ['category_id', 'obligation'], 'sort' => ['position', 'document'], 'default' => 'position'],
        'parent-guide-topics' => ['table' => 'parent_guide_topics', 'schema' => 'ParentGuideTopic', 'filters' => [], 'sort' => ['position', 'title'], 'default' => 'position'],
        'collection-analyses' => ['table' => 'collection_analyses', 'schema' => 'CollectionAnalysis', 'filters' => ['publisher_id'], 'sort' => ['analysed_on', 'analysis_number'], 'default' => '-analysed_on'],
    ];

    /** Öffentliche Zeilen: nicht gelöscht, redaktionelle Inhalte nur veröffentlicht. */
    public static function query(string $resource): Builder
    {
        $query = DB::table(self::ALL[$resource]['table']);
        match ($resource) {
            'norm-hierarchies', 'mandatory-documents', 'parent-guide-topics', 'legal-bases' => $query->where('content_status', 'published')->whereNull('deleted_at'),
            'publishers', 'school-sites' => $query->whereNull('deleted_at'),
            'legal-acts' => Erlasse::published($query)->whereNull('legal_acts.deleted_at')->whereIn('publisher_id', DB::table('publishers')->whereNull('deleted_at')->select('id')),
            'sections', 'collection-analyses' => $query->whereIn('publisher_id', DB::table('publishers')->whereNull('deleted_at')->select('id')),
            default => null,
        };

        return $query;
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return list<array<string, mixed>>
     */
    public static function present(string $resource, Collection $rows): array
    {
        $more = $rows->isEmpty() ? [] : match ($resource) {
            'publishers' => self::publishers($rows),
            'legal-acts' => self::acts($rows),
            'school-communities' => self::communities($rows),
            'norm-hierarchies' => self::hierarchies($rows),
            'parent-guide-topics' => self::topics($rows),
            'collection-analyses' => self::analyses($rows),
            default => [],
        };

        return array_values($rows->map(fn (stdClass $row): array => Beschreibung::resource(self::ALL[$resource]['schema'], $row, $more[$row->id] ?? []))->all());
    }

    /** Fassungen, neueste zuerst; mit Stichtag nur jene, die dann galten. */
    public static function versions(?string $validOn = null): Builder
    {
        return DB::table('act_versions')->where('status', '<>', 'draft')
            ->when($validOn, fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereNull('valid_from')->orWhere('valid_from', '<=', $validOn))
                ->where(fn (Builder $w) => $w->whereNull('valid_until')->orWhere('valid_until', '>=', $validOn)))
            ->orderByRaw('valid_from desc nulls last')->orderBy('position')->orderBy('id');
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return array<string, array<string, mixed>>
     */
    private static function publishers(Collection $rows): array
    {
        $ids = $rows->pluck('id');
        $acts = Erlasse::published(DB::table('legal_acts'))->whereIn('publisher_id', $ids)->whereNull('deleted_at')->groupBy('publisher_id')->selectRaw('publisher_id, count(*) as anzahl')->pluck('anzahl', 'publisher_id');
        $sections = DB::table('sections')->whereIn('publisher_id', $ids)->groupBy('publisher_id')->selectRaw('publisher_id, count(*) as anzahl')->pluck('anzahl', 'publisher_id');
        $analyses = DB::table('collection_analyses')->whereIn('publisher_id', $ids)->orderBy('analysis_number')->pluck('findings', 'publisher_id');

        return $ids->mapWithKeys(fn (string $id): array => [$id => [
            'document_count' => (int) ($acts[$id] ?? 0), 'section_count' => (int) ($sections[$id] ?? 0), 'findings' => Felder::phpArray((string) ($analyses[$id] ?? '{}')),
        ]])->all();
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return array<string, array<string, mixed>>
     */
    private static function acts(Collection $rows): array
    {
        $ids = $rows->pluck('id');
        $versions = self::versions(now()->toDateString())->whereIn('legal_act_id', $ids)->get()->groupBy('legal_act_id');
        $topics = DB::table('legal_act_topics')->join('topics', 'topics.id', '=', 'topic_id')->whereIn('legal_act_id', $ids)->orderBy('topics.position')->get(['legal_act_id', 'topic_key'])->groupBy('legal_act_id');

        return $ids->mapWithKeys(function (string $id) use ($versions, $topics): array {
            $current = Zeilen::of($versions, $id)->first();

            return [$id => ['current_version' => $current === null ? null : Beschreibung::resource('ActVersion', $current), 'topic_keys' => Zeilen::of($topics, $id)->pluck('topic_key')->values()->all()]];
        })->all();
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return array<string, array<string, mixed>>
     */
    private static function communities(Collection $rows): array
    {
        $members = DB::table('school_community_members')->whereIn('school_community_id', $rows->pluck('id'))->get()->groupBy('school_community_id');

        return $rows->mapWithKeys(fn (stdClass $r): array => [$r->id => ['member_municipality_ids' => Zeilen::of($members, $r->id)->pluck('municipality_id')->values()->all()]])->all();
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return array<string, array<string, mixed>>
     */
    private static function hierarchies(Collection $rows): array
    {
        $entries = $rows->count() === 1 ? Paket::entries('norm_hierarchies', $rows->first()?->hierarchy_key) : Paket::entries('norm_hierarchies');

        return $rows->mapWithKeys(fn (stdClass $r): array => [$r->id => ['nodes' => $entries[$r->hierarchy_key]['nodes'] ?? [], 'edges' => $entries[$r->hierarchy_key]['edges'] ?? []]])->all();
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return array<string, array<string, mixed>>
     */
    private static function topics(Collection $rows): array
    {
        $entries = Paket::entries('parent_guide_topics');
        $titles = Erlasse::published(DB::table('legal_acts'), current: true)->join('publishers', 'publishers.id', '=', 'publisher_id')->where('publishers.level', 'municipal')->whereNull('publishers.deleted_at')->whereNull('legal_acts.deleted_at')
            ->orderBy('legal_acts.id')->pluck('legal_acts.title', 'legal_acts.id')->map(Titelsuche::normalize(...))->reject(Titelsuche::isDecision(...));

        return $rows->mapWithKeys(fn (stdClass $r): array => [$r->id => [
            'provisions' => $entries[$r->topic_key]['provisions'] ?? [], 'hierarchy_keys' => $entries[$r->topic_key]['hierarchy_keys'] ?? [],
            'document_ids' => $titles->filter(fn (string $t): bool => Titelsuche::found($r->match_pattern, $t) && ! Titelsuche::found($r->exclusion_pattern, $t))->keys()->all(),
        ]])->all();
    }

    /**
     * @param  Collection<int, stdClass>  $rows
     * @return array<string, array<string, mixed>>
     */
    private static function analyses(Collection $rows): array
    {
        $checks = DB::table('guideline_checks')->join('guideline_rules', 'guideline_rules.id', '=', 'guideline_rule_id')->whereIn('collection_analysis_id', $rows->pluck('id'))
            ->orderBy('guideline_rules.position')->get(['collection_analysis_id', 'clause', 'title', 'status', 'guideline_checks.text'])->groupBy('collection_analysis_id');

        return $rows->mapWithKeys(fn (stdClass $r): array => [$r->id => ['checks' => Zeilen::of($checks, $r->id)->map(fn (stdClass $c): array => Beschreibung::resource('GuidelineCheck', $c))->values()->all()]])->all();
    }
}
