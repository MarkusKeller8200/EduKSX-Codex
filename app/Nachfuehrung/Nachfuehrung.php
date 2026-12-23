<?php

namespace App\Nachfuehrung;

use App\Bestand\Felder;
use App\Fachlogik\Rechtsaenderung;
use App\Fachlogik\Textvergleich;
use App\Models\Erlass;
use App\Models\Fassung;
use App\Support\Bereiche;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Bundes- und Kantonsrecht nachführen (#41, CDX-F-06, CDX-NF-02): neue Fassungen erkennen und als Entwurf ablegen.
 * Öffentlich werden sie erst durch die Redaktion (CDX-F-23); dann entstehen Unterschied und Prüfaufträge.
 */
final class Nachfuehrung
{
    public const SETTING = 'nachfuehrung.aktiv';

    /** Ergebnis des letzten Laufs für die Redaktion */
    public const LAST = 'codex:nachfuehrung';

    public function __construct(private readonly Fedlex $fedlex, private readonly Zhlex $zhlex, private readonly Rechtsaenderung $changes) {}

    /**
     * @param  list<string>  $only  Fundstellen wie «SR 210»; leer = alle
     * @return array{geprueft: int, neu: list<string>, fehler: list<string>}
     */
    public function run(bool $dry, array $only = []): array
    {
        $acts = Erlass::query()->whereNotNull('citation')->whereNull('deleted_at')->when($only !== [], fn (Builder $q) => $q->whereIn('citation', $only))->orderBy('position')->get();
        $result = ['geprueft' => 0, 'neu' => [], 'fehler' => []];
        $federal = $acts->filter(fn (Erlass $a): bool => str_starts_with((string) $a->getAttribute('citation'), 'SR '))->values();
        try {
            $versions = $this->fedlex->versions($federal);
        } catch (Throwable $e) {
            $result['fehler'][] = 'Fedlex: '.self::reason($e);
            $versions = [];
            $acts = $acts->diff($federal);
        }
        foreach ($acts as $act) {
            $isFederal = $federal->contains($act);
            try {
                $source = $isFederal ? $this->fedlex : $this->zhlex;
                foreach ($this->unknown($act, $isFederal ? ($versions[$act->id] ?? []) : $this->zhlex->versions($act)) as $version) {
                    $values = $source->fetch($version);
                    if ($values['valid_from'] > now()->toDateString()) {
                        continue;   // künftige Nachträge erst, wenn sie gelten
                    }
                    if (! $dry) {
                        $this->store($act, $values);
                    }
                    $result['neu'][] = "{$act->getAttribute('citation')} {$act->title}: ".($isFederal ? 'Stand '.Felder::displayDate($version['ab'] ?? null) : "Nachtrag {$version['nummer']}");
                }
                $result['geprueft']++;
            } catch (Throwable $e) {
                $result['fehler'][] = "{$act->getAttribute('citation')}: ".self::reason($e);
            }
        }
        if (! $dry && $only === []) {
            Cache::forever(self::LAST, ['am' => now()->toIso8601String(), 'geprueft' => $result['geprueft'], 'neu' => count($result['neu']), 'fehler' => $result['fehler']]);
        }

        return $result;
    }

    /** @return Builder<Fassung> Entwürfe, über die noch niemand entschieden hat */
    public static function pending(): Builder
    {
        return Fassung::query()->where('status', 'draft')->whereNull('extra->nachfuehrung->abgelehnt')->whereNotNull('extra->nachfuehrung->gefunden')->orderBy('valid_from')->orderBy('supplement_number');
    }

    /** Fassung freigeben: Sie gilt, die bisherige ist ersetzt; mit Text entstehen Unterschied und Prüfaufträge. */
    public function accept(Fassung $version, bool $withText, ?string $userId): int
    {
        DB::transaction(function () use ($version, $withText, $userId): void {
            $act = Erlass::query()->whereKey($version->legal_act_id)->lockForUpdate()->firstOrFail();
            if ($version->refresh()->status !== 'draft') {
                throw ValidationException::withMessages(['fassung' => 'Über diese Fassung ist schon entschieden.']);
            }
            if ($withText && $version->text_draft !== null) {
                $version->fill(['text_markdown' => $version->text_draft, 'text_origin' => 'generated', 'text_approved_by_id' => $userId, 'text_approved_at' => now(),
                    'paragraph_count' => preg_match_all('/^[¹²³⁴⁵⁶⁷⁸⁹]/mu', $version->text_draft), 'footnote_count' => preg_match_all('/^\[\^\d+\]:/m', $version->text_draft)]);
            }
            $before = Fassung::query()->where('legal_act_id', $act->id)->where('valid_from', '<', $version->valid_from)->where('status', '<>', 'draft')->orderBy('valid_from')->get();
            foreach ($before->where('status', 'current')->values() as $old) {
                $next = $before->first(fn (Fassung $f): bool => $f->valid_from > $old->valid_from) ?? $version;
                $extra = Felder::json($old->getRawOriginal('extra'));
                unset($extra['text']['in_kraft_bis']);
                // Bestand: «in Kraft bis» nennt den Tag, ab dem die nächste Fassung gilt; eine frühere als die bisher bekannte geht vor
                $old->update(['status' => 'superseded', 'valid_until' => $old->valid_until === null ? $next->valid_from : min($old->valid_until, $next->valid_from), 'extra' => self::json($extra)]);
            }
            $extra = Felder::json($version->getRawOriginal('extra'));
            unset($extra['nachfuehrung']);
            $later = Fassung::query()->where('legal_act_id', $act->id)->where('valid_from', '>', $version->valid_from)->where('status', '<>', 'draft')->min('valid_from');
            $version->fill(['status' => $later === null || $later > now()->toDateString() ? 'current' : 'superseded', 'valid_until' => $later, 'text_draft' => null]);
            // Als künftige Fassung schon ohne Text erfasst: Sie behält ihre Kennung und bekommt Text und Angaben
            $announced = Fassung::query()->where('legal_act_id', $act->id)->where('valid_from', $version->valid_from)->where('status', '<>', 'draft')->whereNull('text_markdown')->first();
            if ($announced !== null) {
                $announced->fill(Arr::except($version->getAttributes(), ['id', 'position', 'extra']))->fill(['extra' => self::json([...Felder::json($announced->getRawOriginal('extra')), ...$extra])]);
                $version->delete();
                $version = $announced;
            } else {
                $version->fill(['extra' => self::json($extra)]);
            }
            $version->save();
            if ($version->text_markdown !== null) {
                $act->update(['has_full_text' => true]);
                $this->difference($before->whereNotNull('text_markdown')->last(), $version);
            }
        });
        Bereiche::flush();
        $this->changes->storeAll();

        return $this->changes->createReviews();
    }

    /** Ablehnen: Der Entwurf bleibt vermerkt, damit der nächste Lauf dieselbe Fassung nicht wieder bringt. */
    public function reject(Fassung $version): void
    {
        $extra = Felder::json($version->getRawOriginal('extra'));
        $extra['nachfuehrung']['abgelehnt'] = now()->toDateString();
        $version->update(['extra' => self::json($extra), 'text_markdown' => null, 'text_draft' => null]);
    }

    /** Fassungen, deren Nachfolgerin heute gilt, sind ersetzt; täglich, unabhängig vom Schalter der Nachführung. */
    public static function rollOver(): void
    {
        $changed = Fassung::query()->where('status', 'current')->where('valid_until', '<=', now()->toDateString())->whereHas('act', fn (Builder $q) => $q->whereNotNull('citation'))->update(['status' => 'superseded']);
        if ($changed > 0) {
            Bereiche::flush();
        }
    }

    /**
     * Nur Fassungen nach der neuesten bekannten, die schon gilt: Ältere fehlen im Bestand absichtlich (Auswahl der
     * Textfassungen). Eine Fassung ohne Text nach der letzten mit Text ist nur angekündigt; ihr Text wird noch geholt.
     *
     * @template T of array{nummer: string}
     *
     * @param  list<T>  $versions
     * @return list<T>
     */
    private function unknown(Erlass $act, array $versions): array
    {
        $today = now()->toDateString();
        $known = [];
        $limit = 0;
        $stored = Fassung::query()->where('legal_act_id', $act->id)->get(['supplement_number', 'label', 'valid_from', 'status', DB::raw('text_markdown is not null as has_text')]);
        $latest = $stored->where('has_text', true)->max('valid_from');
        foreach ($stored as $f) {
            $number = (int) ($f->getAttribute('supplement_number') ?? preg_replace('/\D+/', '', (string) preg_replace('/^Stand (\d\d)\.(\d\d)\.(\d{4})$/', '$3$2$1', $f->label)));
            $announced = $f->status !== 'draft' && ! $f->getAttribute('has_text') && $latest !== null && $f->valid_from > $latest;
            if (! $announced) {
                $known[$number] = true;
                $limit = $f->valid_from === null || $f->valid_from <= $today ? max($limit, $number) : $limit;
            }
        }
        $new = array_values(array_filter($versions, fn (array $v): bool => (int) $v['nummer'] > $limit && ! isset($known[(int) $v['nummer']])));
        usort($new, fn (array $a, array $b): int => $a['nummer'] <=> $b['nummer']);

        return $new;
    }

    /** @param  array<string, mixed>  $values */
    private function store(Erlass $act, array $values): void
    {
        $text = $values['text_markdown'] ?? $values['text_draft'] ?? null;
        $before = $text === null ? null : Fassung::query()->where('legal_act_id', $act->id)->where('valid_from', '<', $values['valid_from'])->whereNotNull('text_markdown')->orderByDesc('valid_from')->value('text_markdown');
        $values['extra'] = self::json([...$values['extra'], 'nachfuehrung' => ['gefunden' => now()->toDateString(), 'unterschied' => is_string($before) ? Textvergleich::compare($before, (string) $text)['zusammenfassung'] : null]]);
        Fassung::query()->create([...$values, 'legal_act_id' => $act->id, 'status' => 'draft', 'captured_on' => now()->toDateString(),
            'position' => (int) Fassung::query()->where('legal_act_id', $act->id)->min('position') - 1]);
    }

    private function difference(?Fassung $old, Fassung $new): void
    {
        if ($old === null) {
            return;
        }
        $result = Textvergleich::compare((string) $old->text_markdown, (string) $new->text_markdown);
        DB::table('act_version_differences')->insertOrIgnore(['id' => (string) Str::uuid7(), 'old_version_id' => $old->id, 'new_version_id' => $new->id,
            'changes' => json_encode($result['aenderungen'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'summary' => json_encode($result['zusammenfassung'], JSON_THROW_ON_ERROR)]);
    }

    /** @param  array<string, mixed>  $extra */
    private static function json(array $extra): string
    {
        return json_encode((object) $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private static function reason(Throwable $e): string
    {
        return Str::limit(trim((string) preg_replace('/\s+/', ' ', $e->getMessage())), 160);
    }
}
