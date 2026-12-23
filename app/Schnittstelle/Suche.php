<?php

namespace App\Schnittstelle;

use App\Sammlung\Erlasse;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Suche in Titel, Fundstelle und Text der am Stichtag gültigen Fassungen; jedes Wort muss vorkommen, auch als Wortteil.
 * Treffer im Titel zuerst, dann alphabetisch.
 *
 * Schnell auch bei vielen Fassungen (CDX-NF-04): Seltene Wörter grenzt der Trigramm-Index ein. Bei häufigen Wörtern werden
 * die Texte in der Reihenfolge der Ausgabe gelesen, bis genug Treffer da sind.
 */
final class Suche
{
    /** So viele Fassungen mit dem längsten Wort gelten noch als wenige */
    private const FEW = 100;

    private const COLUMNS = ['a.id', 'a.title', 'a.citation', 'a.act_key', 'p.name as publisher', 'v.label', 'v.supplement_number', 'v.text_markdown', 'v.file_url', 'v.source_url', 'v.paragraph_count'];

    /** @return non-empty-list<string> höchstens acht Wörter */
    public static function words(string $query): array
    {
        return array_slice(preg_split('/\s+/u', trim($query)) ?: [$query], 0, 8);
    }

    /**
     * @param  non-empty-list<string>  $words
     * @param  list<string>|null  $only  nur diese Erlasse (Kennungen)
     * @return Collection<int, stdClass>
     */
    public static function find(array $words, string $validOn, ?string $publisherId, ?string $level, int $limit, ?array $only = null): Collection
    {
        $longest = array_reduce($words, fn (string $best, string $w): string => mb_strlen($w) > mb_strlen($best) ? $w : $best, '');
        $versions = Ressourcen::versions($validOn)->select(['id', 'legal_act_id'])->distinct('legal_act_id')->reorder('legal_act_id')->orderByRaw('valid_from desc nulls last')->orderBy('position');
        $rows = Erlasse::published(DB::table('legal_acts as a'), table: 'a')->join('publishers as p', 'p.id', '=', 'a.publisher_id')->leftJoinSub($versions, 'g', 'g.legal_act_id', '=', 'a.id')
            ->whereNull('a.deleted_at')->whereNull('p.deleted_at')
            ->when($publisherId !== null, fn (Builder $q) => $q->where('p.id', $publisherId))->when($level !== null, fn (Builder $q) => $q->where('p.level', $level))
            ->when($only !== null, fn (Builder $q) => $q->whereIn('a.id', $only))
            ->orderByRaw('(a.title ILIKE ?) DESC', [self::like($words[0])])->orderBy('a.title')->orderBy('a.id')
            ->select(['a.id', 'g.id as version'])->selectRaw("(a.title ILIKE ? OR coalesce(a.citation, '') ILIKE ?) AS named", [self::like($longest), self::like($longest)])->get();

        $few = DB::table('act_versions')->whereLike('text_markdown', self::like($longest))->limit(self::FEW)->pluck('id');
        if ($few->count() < self::FEW) {
            $few = $few->flip();
            $rows = $rows->filter(fn (stdClass $r): bool => $r->named || $few->has((string) $r->version))->values();
        }

        $found = new Collection;
        for ($from = 0, $size = max(100, 2 * $limit); $from < $rows->count() && $found->count() < $limit; $from += $size, $size = min(4000, 2 * $size)) {
            $part = $rows->slice($from, $size);
            $hits = self::matching($words, $part)->keyBy('id');
            $found = $found->concat($part->map(fn (stdClass $r): ?stdClass => $hits->get($r->id))->filter());
        }

        return $found->take($limit)->values();
    }

    /**
     * @param  list<string>  $words
     * @param  Collection<int, stdClass>  $rows
     * @return Collection<int, stdClass>
     */
    private static function matching(array $words, Collection $rows): Collection
    {
        $query = DB::table('legal_acts as a')->join('publishers as p', 'p.id', '=', 'a.publisher_id')
            ->leftJoin('act_versions as v', fn ($join) => $join->on('v.legal_act_id', '=', 'a.id')->whereIn('v.id', $rows->pluck('version')->filter()->all()))
            ->whereIn('a.id', $rows->pluck('id')->all());
        foreach ($words as $word) {
            $like = self::like($word);
            $query->where(fn (Builder $w) => $w->whereLike('a.title', $like)->orWhereLike('a.citation', $like)->orWhereLike('v.text_markdown', $like));
        }

        return $query->get(self::COLUMNS);
    }

    private static function like(string $word): string
    {
        return '%'.addcslashes($word, '%_\\').'%';
    }
}
