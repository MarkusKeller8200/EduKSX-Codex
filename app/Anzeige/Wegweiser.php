<?php

namespace App\Anzeige;

use App\Bestand\Felder;
use App\Fachlogik\Texte;
use App\Fachlogik\Textstelle;
use App\Fachlogik\Titelsuche;
use App\Support\Bereiche;
use App\Support\Zeilen;
use Illuminate\Support\Facades\DB;
use stdClass;

/** Elternwegweiser und Praxisthemen: Fragen mit Rechtsstellen, Dokumenten der Gemeinden und Hinweisen. */
final class Wegweiser
{
    /** @return list<array<string, mixed>> */
    public static function topics(string $audience): array
    {
        $texts = new Texte;
        $provisions = DB::table('parent_guide_provisions')->orderBy('position')->get()->groupBy('parent_guide_topic_id');
        $notes = DB::table('guide_topic_notes')->whereNull('deleted_at')->orderBy('position')->get()->groupBy('parent_guide_topic_id');
        $hierarchies = DB::table('parent_guide_topic_hierarchies')->join('norm_hierarchies', 'norm_hierarchies.id', '=', 'norm_hierarchy_id')
            ->where('content_status', 'published')->orderBy('parent_guide_topic_hierarchies.position')->get(['parent_guide_topic_id', 'hierarchy_key'])->groupBy('parent_guide_topic_id');

        return array_values(DB::table('parent_guide_topics')->where('audience', $audience)->where('content_status', 'published')->whereNull('deleted_at')->orderBy('position')->get()
            ->map(function (stdClass $topic) use ($texts, $provisions, $notes, $hierarchies): array {
                $places = [];
                foreach (Zeilen::of($provisions, $topic->id) as $provision) {
                    $text = $texts->latest($provision->legal_act_id);
                    $excerpt = $text === null ? '' : Textstelle::text($text['text'], $provision->location);
                    if ($text !== null && $excerpt !== '') {
                        $places[] = ['ls' => $text['key'], 'nachtrag' => $text['nummer'], 'fundstelle' => $text['fundstelle'], 'titel' => $text['titel'], 'stelle' => $provision->location, 'text' => $excerpt];
                    }
                }

                return [
                    'id' => (string) preg_replace('/^praxis-/', '', $topic->topic_key),
                    ...Felder::toDisplay('parent_guide_topics', $topic),
                    'stellen' => $places,
                    'themen' => Zeilen::of($hierarchies, $topic->id)->pluck('hierarchy_key')->all(),
                    'dokumente' => self::documents($topic->match_pattern, $topic->exclusion_pattern),
                    'hinweise' => Zeilen::of($notes, $topic->id)->map(fn (stdClass $n): array => Felder::toDisplay('guide_topic_notes', $n))->values()->all(),
                ];
            })->all());
    }

    /** @return list<array{org: string, titel: string, url: string|null}> */
    private static function documents(?string $pattern, ?string $exclusion): array
    {
        if ($pattern === null) {
            return [];
        }
        $out = [];
        /** @var array{org: string, titel: string, url: string|null} $d */
        foreach (Bereiche::get('dokumente') as $d) {
            $title = Titelsuche::normalize($d['titel']);
            if (! Titelsuche::isDecision($title) && Titelsuche::found($pattern, $title) && ! Titelsuche::found($exclusion, $title)) {
                $out["{$d['org']}:{$title}"] ??= ['org' => $d['org'], 'titel' => $d['titel'], 'url' => $d['url']];
            }
        }

        return array_values($out);
    }
}
