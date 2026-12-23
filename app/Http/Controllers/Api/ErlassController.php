<?php

namespace App\Http\Controllers\Api;

use App\Fachlogik\Textstelle;
use App\Fachlogik\Textvergleich;
use App\Sammlung\Erlasse;
use App\Schnittstelle\Beschreibung;
use App\Schnittstelle\Ressourcen;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/** Fassungen, Texte, Unterschiede und Suche in Erlassen. */
final class ErlassController
{
    public function versions(Request $request, string $id): JsonResponse|Response
    {
        $this->act($id);
        $data = Ressourcen::versions(self::date($request, 'valid_on'))->where('legal_act_id', $id)->get()->map(fn (stdClass $v): array => Beschreibung::resource('ActVersion', $v))->all();

        return ETag::publicJson($request, ['data' => $data, 'meta' => ['limit' => count($data), 'next_cursor' => null, 'has_more' => false], 'links' => ['next' => null]]);
    }

    public function differences(Request $request, string $id): JsonResponse|Response
    {
        $this->act($id);
        $versions = Ressourcen::versions()->where('legal_act_id', $id)->whereNotNull('text_markdown')->get()->keyBy('id');
        $new = $request->query('new_version_id') === null ? $versions->first() : $versions->get((string) $request->string('new_version_id'));
        $old = $request->query('old_version_id') === null ? $versions->values()->get(1) : $versions->get((string) $request->string('old_version_id'));
        if ($new === null || $old === null) {
            throw ProblemException::common(422, 'validation_failed', 'Für den Vergleich braucht es zwei Fassungen dieses Erlasses mit Text.');
        }

        return ETag::publicJson($request, ['data' => ['old_label' => $old->label, 'new_label' => $new->label, 'changes' => self::changes(Textvergleich::compare($old->text_markdown, $new->text_markdown)['aenderungen'], Textstelle::paragraphs($new->text_markdown))]]);
    }

    public function text(Request $request, string $id): JsonResponse|Response
    {
        $version = $this->version($id);
        abort_if($version->text_markdown === null, 404);

        return ETag::publicJson($request, ['data' => [
            'act_version_id' => $version->id, 'text_markdown' => $version->text_markdown,
            'text_origin' => $version->text_origin, 'authoritative_url' => $version->file_url ?? $version->source_url,
            'outline' => array_values(array_unique(Textstelle::locations(Textstelle::paragraphs($version->text_markdown)))),
        ]]);
    }

    public function file(string $id): RedirectResponse
    {
        $version = $this->version($id);
        $url = (string) ($version->file_url ?? $version->source_url);
        abort_unless(Str::startsWith($url, ['https://', 'http://']), 404);

        return redirect()->away($url);
    }

    public function search(Request $request): JsonResponse|Response
    {
        $query = trim((string) $request->string('q'));
        if (mb_strlen($query) < 2 || mb_strlen($query) > 200) {
            throw ProblemException::common(422, 'validation_failed', 'q muss 2 bis 200 Zeichen lang sein.');
        }
        $words = array_slice(preg_split('/\s+/u', $query) ?: [], 0, 8);
        $limit = $request->filled('limit') ? min(200, max(1, $request->integer('limit'))) : 50;
        $publisher = $request->query('publisher_id');
        $valid = self::date($request, 'valid_on') ?? now()->toDateString();
        $versions = Ressourcen::versions($valid)->select('*')->distinct('legal_act_id')->reorder('legal_act_id')->orderByRaw('valid_from desc nulls last')->orderBy('position');
        $rows = Erlasse::published(DB::table('legal_acts as a'), table: 'a')->join('publishers as p', 'p.id', '=', 'a.publisher_id')->leftJoinSub($this->first($versions), 'v', 'v.legal_act_id', '=', 'a.id')
            ->whereNull('a.deleted_at')->whereNull('p.deleted_at');
        foreach ($words as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $rows->where(fn ($w) => $w->whereLike('a.title', $like)->orWhereLike('a.citation', $like)->orWhereLike('v.text_markdown', $like));
        }
        if (is_string($publisher) && $publisher !== '') {
            $rows->where('p.id', Str::isUuid($publisher) ? $publisher : throw ProblemException::common(422, 'validation_failed', 'publisher_id ist ungültig.'));
        }
        if ($request->filled('level')) {
            $rows->where('p.level', (string) $request->string('level'));
        }
        $first = '%'.addcslashes($words[0], '%_\\').'%';
        $found = $rows->orderByRaw('(a.title ILIKE ?) DESC', [$first])->orderBy('a.title')->orderBy('a.id')->limit($limit + 1)
            ->get(['a.id', 'a.title', 'a.citation', 'a.act_key', 'p.name as publisher', 'v.label', 'v.supplement_number', 'v.text_markdown', 'v.file_url', 'v.source_url', 'v.paragraph_count']);

        return ETag::publicJson($request, [
            'data' => $found->take($limit)->map(fn (stdClass $r): array => $this->hit($r, $words))->all(),
            'meta' => ['limit' => $limit, 'next_cursor' => null, 'has_more' => $found->count() > $limit], 'links' => ['next' => null],
        ]);
    }

    /** Fundstelle wie «LS 412.100 § 28» dem Erlass und der Fassung am Stichtag zuordnen. */
    public function citation(Request $request): JsonResponse|Response
    {
        $citation = trim((string) preg_replace('/\s+/u', ' ', (string) $request->string('citation')));
        if (preg_match('/^((?:LS|SR|GS)\s[\d.a-z]*\d)\s*,?\s*((?:§§?|Art\.?)\s*\d+\s*[a-z]?)?/ui', $citation, $m) !== 1) {
            throw ProblemException::common(422, 'validation_failed', 'citation muss mit «LS» oder «SR» und der Nummer beginnen.');
        }
        $act = Ressourcen::query('legal-acts')->join('publishers as p', 'p.id', '=', 'publisher_id')->whereRaw('lower(citation) = ?', [mb_strtolower($m[1])])->first(['legal_acts.*', 'p.name as publisher']);
        abort_if($act === null, 404);
        $version = Ressourcen::versions(self::date($request, 'valid_on') ?? now()->toDateString())->where('legal_act_id', $act->id)->first();
        $location = null;
        $text = '';
        if (isset($m[2]) && $version?->text_markdown !== null) {
            $number = trim((string) preg_replace('/^(§§?|Art\.?)\s*/ui', '', $m[2]));
            foreach (["§ {$number}.", "Art. {$number}"] as $candidate) {
                $text = Textstelle::text($version->text_markdown, $candidate);
                if ($text !== '') {
                    $location = $candidate;
                    break;
                }
            }
            abort_if($location === null, 404);
        }

        return ETag::publicJson($request, ['data' => [
            'legal_act_id' => $act->id, 'title' => $act->title, 'publisher_name' => $act->publisher, 'version_label' => $version?->label, 'location' => $location, 'excerpt' => $text,
            'type' => 'legal_act', 'url' => self::page($act->act_key, $version),
        ]]);
    }

    /**
     * Änderungen mit englischen Feldern; «parts» nennt bei geänderten Absätzen gleich gebliebene, entfernte und neue Wörter.
     *
     * @param  list<array<string, mixed>>  $changes
     * @param  list<string>  $paragraphs  Absätze der neueren Fassung
     * @return list<array<string, mixed>>
     */
    public static function changes(array $changes, array $paragraphs): array
    {
        $names = ['=' => 'equal', '-' => 'removed', '+' => 'added'];

        return array_map(fn (array $c): array => match ($c['op']) {
            '+' => ['operation' => 'added', 'text' => $paragraphs[$c['i']] ?? ''],
            '-' => ['operation' => 'removed', 'text' => $c['text']],
            default => ['operation' => 'changed', 'text' => $paragraphs[$c['i']] ?? '', 'parts' => array_map(fn (array $p): array => ['operation' => $names[$p[0]], 'text' => $p[1]], $c['teile'])],
        }, $changes);
    }

    public static function date(Request $request, string $name): ?string
    {
        $value = $request->query($name);
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_string($value) || preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw ProblemException::common(422, 'validation_failed', "{$name} muss ein Datum sein (JJJJ-MM-TT).");
        }

        return $value;
    }

    private static function page(?string $key, ?stdClass $version): ?string
    {
        if ($version?->paragraph_count === null && $version?->text_markdown !== null) {
            return route('dokument', ['dokument' => $key]);
        }

        return $version?->paragraph_count === null ? ($version->file_url ?? $version->source_url ?? null) : route('text', ['ls' => $key, 'nachtrag' => $version->supplement_number]);
    }

    private function first(Builder $versions): Builder
    {
        return $versions->select(['legal_act_id', 'label', 'supplement_number', 'text_markdown', 'file_url', 'source_url', 'paragraph_count']);
    }

    /**
     * @param  list<string>  $words
     * @return array<string, mixed>
     */
    private function hit(stdClass $row, array $words): array
    {
        $location = null;
        $excerpt = '';
        if ($row->text_markdown !== null) {
            $paragraphs = Textstelle::paragraphs($row->text_markdown);
            foreach ($paragraphs as $i => $paragraph) {
                $at = mb_stripos($paragraph, $words[0]);
                if ($at !== false) {
                    $location = Textstelle::locations($paragraphs)[$i] ?? null;
                    $excerpt = trim(mb_substr(Textstelle::withoutNotes($paragraph), max(0, $at - 80), 240));
                    break;
                }
            }
        }

        return [
            'legal_act_id' => $row->id, 'title' => $row->title, 'publisher_name' => $row->publisher, 'version_label' => $row->label, 'location' => $location, 'excerpt' => $excerpt,
            'type' => $row->citation === null ? 'document' : 'legal_act', 'url' => self::page($row->act_key, $row),
        ];
    }

    private function act(string $id): void
    {
        abort_unless(Str::isUuid($id) && Ressourcen::query('legal-acts')->where('id', $id)->exists(), 404);
    }

    private function version(string $id): stdClass
    {
        $version = Str::isUuid($id) ? Ressourcen::versions()->where('id', $id)->first() : null;
        abort_if($version === null, 404);
        $this->act($version->legal_act_id);

        return $version;
    }
}
