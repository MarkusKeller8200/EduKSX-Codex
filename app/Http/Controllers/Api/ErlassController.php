<?php

namespace App\Http\Controllers\Api;

use App\Fachlogik\Textstelle;
use App\Fachlogik\Textvergleich;
use App\Schnittstelle\Beschreibung;
use App\Schnittstelle\Ressourcen;
use App\Schnittstelle\Suche;
use App\Schnittstelle\Treffer;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Problem\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
        $words = Suche::words($query);
        $limit = $request->filled('limit') ? min(200, max(1, $request->integer('limit'))) : 50;
        $publisher = $request->query('publisher_id');
        $valid = self::date($request, 'valid_on') ?? now()->toDateString();
        if (is_string($publisher) && $publisher !== '' && ! Str::isUuid($publisher)) {
            throw ProblemException::common(422, 'validation_failed', 'publisher_id ist ungültig.');
        }
        $found = Suche::find($words, $valid, is_string($publisher) && $publisher !== '' ? $publisher : null, $request->filled('level') ? (string) $request->string('level') : null, $limit + 1);

        return ETag::publicJson($request, [
            'data' => $found->take($limit)->map(fn (stdClass $r): array => Treffer::hit($r, $words))->all(),
            'meta' => ['limit' => $limit, 'next_cursor' => null, 'has_more' => $found->count() > $limit], 'links' => ['next' => null],
        ]);
    }

    /** Fundstelle wie «LS 412.100 § 28» dem Erlass und der Fassung am Stichtag zuordnen. */
    public function citation(Request $request): JsonResponse|Response
    {
        $citation = Treffer::parse((string) $request->string('citation'));
        if ($citation === null) {
            throw ProblemException::common(422, 'validation_failed', 'citation muss mit «LS» oder «SR» und der Nummer beginnen.');
        }

        return ETag::publicJson($request, ['data' => Treffer::citation($citation, self::date($request, 'valid_on') ?? now()->toDateString()) ?? abort(404)]);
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
