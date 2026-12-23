<?php

namespace App\Sammlung;

use App\Fachlogik\Titelsuche;
use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Erlasse der eigenen Sammlung: anlegen, neue Fassung, publizieren, aufheben (CDX-F-16, CX9, CX14). */
final class Erlasse
{
    /**
     * Schränkt auf Erlasse mit mindestens einer publizierten Fassung ein. `$current`: nur jene, die noch gelten.
     */
    public static function published(Builder $query, bool $current = false, string $table = 'legal_acts'): Builder
    {
        return $query->whereExists(fn ($q) => $q->selectRaw('1')->from('act_versions as pv')->whereColumn('pv.legal_act_id', "{$table}.id")
            ->where('pv.status', $current ? '=' : '<>', $current ? 'current' : 'draft'));
    }

    /**
     * @param  array<string, mixed>  $act  Spalten von legal_acts
     * @param  array<string, mixed>  $version  Spalten von act_versions
     */
    public function create(Publisher $publisher, array $act, array $version, bool $publish, bool $similarAccepted, ?string $userId): Erlass
    {
        $this->assertNew($publisher, $version['file_sha256'] ?? null);
        $similar = $similarAccepted ? null : $this->similar($publisher, (string) $act['title']);
        if ($similar !== null) {
            throw ValidationException::withMessages(['aehnlich' => "Es gibt schon «{$similar->title}». Ist das eine neue Fassung davon, bitte dort hinzufügen."]);
        }

        return DB::transaction(function () use ($publisher, $act, $version, $publish, $userId): Erlass {
            $model = Erlass::query()->create([
                ...$act, 'publisher_id' => $publisher->id, 'act_key' => $this->key($publisher, (string) $act['title']),
                'position' => 1 + (int) Erlass::query()->where('publisher_id', $publisher->id)->where('section_id', $act['section_id'])->max('position'),
                'created_by_id' => $userId, 'updated_by_id' => $userId,
            ]);
            $created = $this->version($model, $version);
            if ($publish) {
                $this->publish($created);
            }

            return $model;
        });
    }

    /** @param  array<string, mixed>  $version */
    public function addVersion(Publisher $publisher, Erlass $act, array $version, bool $publish): Fassung
    {
        $this->assertNew($publisher, $version['file_sha256'] ?? null);

        return DB::transaction(function () use ($act, $version, $publish): Fassung {
            $created = $this->version($act, $version);
            if ($publish) {
                $this->publish($created);
            }

            return $created;
        });
    }

    /** Entwurf wird die geltende Fassung; die bisherige gilt bis am Vortag und bleibt als ersetzte Fassung erhalten. */
    public function publish(Fassung $version): void
    {
        DB::transaction(function () use ($version): void {
            Erlass::query()->whereKey($version->legal_act_id)->lockForUpdate()->first();
            if ($version->refresh()->status !== 'draft') {
                throw ValidationException::withMessages(['fassung' => 'Diese Fassung ist schon publiziert.']);
            }
            foreach (Fassung::query()->where('legal_act_id', $version->legal_act_id)->where('status', 'current')->get() as $old) {
                $until = $version->valid_from === null ? null : CarbonImmutable::parse($version->valid_from)->subDay()->toDateString();
                if ($until !== null && $old->valid_from !== null && $old->valid_from > $until) {
                    throw ValidationException::withMessages(['gueltig_seit' => "Die neue Fassung muss nach der bisherigen ({$old->label}) in Kraft treten."]);
                }
                $old->update(['status' => 'superseded', 'valid_until' => $old->valid_until ?? $until]);
            }
            $version->update(['status' => 'current', 'published_on' => $version->getAttribute('published_on') ?? now()->toDateString()]);
        });
    }

    public function repeal(Erlass $act, string $until): void
    {
        $current = Fassung::query()->where('legal_act_id', $act->id)->where('status', 'current')->get();
        if ($current->isEmpty()) {
            throw ValidationException::withMessages(['aufgehoben_per' => 'Der Erlass hat keine geltende Fassung.']);
        }
        foreach ($current as $version) {
            if ($version->valid_from !== null && $version->valid_from > $until) {
                throw ValidationException::withMessages(['aufgehoben_per' => 'Das Datum liegt vor dem Inkrafttreten.']);
            }
        }
        DB::transaction(fn () => $current->each(fn (Fassung $version) => $version->update(['status' => 'repealed', 'valid_until' => $until])));
    }

    /** @param  array<string, mixed>  $values */
    private function version(Erlass $act, array $values): Fassung
    {
        $version = new Fassung([...$values, 'legal_act_id' => $act->id, 'status' => 'draft', 'captured_on' => now()->toDateString(), 'position' => 0]);
        $version->id = (string) Str::uuid7();
        $version->file_url = route('vorschau', ['dokument' => $act->act_key, 'fassung' => $version->id]);
        $version->save();
        if (($values['text_markdown'] ?? null) !== null) {
            $act->update(['has_full_text' => true]);
        }

        return $version;
    }

    /**
     * Text der Fassung setzen: von der Gemeinde geliefert oder aus dem PDF erstellt und freigegeben (CX11).
     */
    public function approveText(Fassung $version, string $markdown, bool $generated, ?string $userId): void
    {
        DB::transaction(function () use ($version, $markdown, $generated, $userId): void {
            $version->update(['text_markdown' => $markdown, 'text_origin' => $generated ? 'generated' : 'publisher', 'text_draft' => null, 'text_approved_by_id' => $userId, 'text_approved_at' => now()]);
            Erlass::query()->whereKey($version->legal_act_id)->firstOrFail()->update(['has_full_text' => true]);
        });
    }

    public function removeText(Fassung $version): void
    {
        DB::transaction(function () use ($version): void {
            $version->update(['text_markdown' => null, 'text_origin' => null, 'text_approved_by_id' => null, 'text_approved_at' => null]);
            Erlass::query()->whereKey($version->legal_act_id)->firstOrFail()
                ->update(['has_full_text' => Fassung::query()->where('legal_act_id', $version->legal_act_id)->whereNotNull('text_markdown')->exists()]);
        });
    }

    /** Dieselbe Datei zweimal in einer Sammlung ist immer ein Versehen (CX14). */
    private function assertNew(Publisher $publisher, ?string $hash): void
    {
        $title = $hash === null ? null : $this->holder($publisher, $hash);
        if ($title !== null) {
            throw ValidationException::withMessages(['datei' => "Genau diese Datei gehört schon zu «{$title}»."]);
        }
    }

    /** Titel des Erlasses, zu dem genau diese Datei schon gehört */
    public function holder(Publisher $publisher, string $hash): ?string
    {
        return DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->where('publisher_id', $publisher->id)
            ->whereNull('legal_acts.deleted_at')->where('file_sha256', $hash)->value('title');
    }

    /** Titel ohne Jahrzahlen, Daten und Satzzeichen, zum Vergleichen */
    public static function core(string $title): string
    {
        return trim((string) preg_replace('/[^a-z]+/', ' ', (string) preg_replace('/\b(vom|stand|fassung|version|v)\b/', ' ', Titelsuche::normalize($title))));
    }

    /** Gleicher Titel, wenn man Jahrzahlen, Daten und Satzzeichen weglässt */
    private function similar(Publisher $publisher, string $title): ?Erlass
    {
        $wanted = self::core($title);

        return $wanted === '' ? null : Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->get()->first(fn (Erlass $a): bool => self::core($a->title) === $wanted);
    }

    private function key(Publisher $publisher, string $title): string
    {
        $base = $publisher->publisher_key.':'.trim(Str::limit(Str::slug($title, ' ', 'de'), 80, ''));
        $key = $base;
        for ($i = 2; Erlass::query()->where('act_key', $key)->exists(); $i++) {
            $key = "{$base} {$i}";
        }

        return $key;
    }
}
