<?php

namespace App\Http\Controllers;

use App\Fachlogik\Titelsuche;
use App\Schnittstelle\Suche;
use App\Schnittstelle\Treffer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Inertia\Response;
use stdClass;

/** Volltextsuche in Titeln und Texten (CDX-F-07): Filter nach Organisation, Ebene, Thema und Stichtag; Fundstellen direkt. */
final class SucheController extends Controller
{
    private const LIMIT = 50;

    public function __invoke(Request $request): Response
    {
        // Falsche Filter aus alten oder abgeänderten Links zählen wie nicht gesetzt
        $filter = Validator::make($request->query(), [
            'q' => ['string', 'min:2', 'max:200'], 'org' => ['string', 'max:80'], 'ebene' => ['in:federal,cantonal,municipal'], 'thema' => ['string', 'max:80'], 'stichtag' => ['date_format:Y-m-d'],
        ])->valid();
        $query = trim((string) ($filter['q'] ?? ''));
        $validOn = (string) ($filter['stichtag'] ?? now()->toDateString());
        $publisher = isset($filter['org']) ? DB::table('publishers')->where('publisher_key', $filter['org'])->whereNull('deleted_at')->value('id') : null;
        $topics = DB::table('norm_hierarchies')->where('content_status', 'published')->whereNull('deleted_at')->orderBy('title')->get(['id', 'hierarchy_key', 'title']);
        $topic = isset($filter['thema']) ? $topics->firstWhere('hierarchy_key', $filter['thema']) : null;
        $result = null;
        if (mb_strlen($query) >= 2) {
            $words = Suche::words($query);
            $citation = Treffer::parse($query);
            $direct = $citation === null ? null : Treffer::citation($citation, $validOn);
            $found = $direct !== null ? collect() : Suche::find($words, $validOn, $publisher, $filter['ebene'] ?? null, self::LIMIT + 1, $topic === null ? null : self::acts($topic->id));
            $result = [
                'fundstelle' => $direct, 'ist_fundstelle' => $citation !== null,
                'treffer' => $found->take(self::LIMIT)->map(fn (stdClass $r): array => Treffer::hit($r, $words))->all(), 'mehr' => $found->count() > self::LIMIT, 'woerter' => $words,
            ];
        }

        return $this->page('suche', [], [
            'q' => $query, 'filter' => ['org' => $publisher === null ? null : $filter['org'], 'ebene' => $filter['ebene'] ?? null, 'thema' => $topic?->hierarchy_key, 'stichtag' => $filter['stichtag'] ?? null],
            'themen' => $topics->map(fn (stdClass $t): array => ['id' => $t->hierarchy_key, 'titel' => $t->title])->all(), 'ergebnis' => $result,
        ]);
    }

    /**
     * Erlasse eines Themas: jene der Normenhierarchie und die kommunalen Dokumente, die zu ihren Suchmustern passen.
     *
     * @return list<string>
     */
    private static function acts(string $hierarchy): array
    {
        $nodes = DB::table('hierarchy_nodes')->where('norm_hierarchy_id', $hierarchy)->get(['legal_act_id', 'match_pattern', 'exclusion_pattern']);
        $patterns = $nodes->whereNotNull('match_pattern');
        $local = $patterns->isEmpty() ? collect() : DB::table('legal_acts')->join('publishers', 'publishers.id', '=', 'publisher_id')->where('level', 'municipal')->whereNull('legal_acts.deleted_at')->pluck('title', 'legal_acts.id')
            ->filter(function (string $title) use ($patterns): bool {
                $normal = Titelsuche::normalize($title);

                return $patterns->contains(fn (stdClass $n): bool => Titelsuche::found($n->match_pattern, $normal) && ! Titelsuche::found($n->exclusion_pattern, $normal));
            })->keys();

        return array_values([...$nodes->pluck('legal_act_id')->filter()->all(), ...$local->all()]);
    }
}
