<?php

namespace App\Http\Controllers;

use App\Bestand\Felder;
use App\Fachlogik\Textvergleich;
use Illuminate\Http\Response as Download;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Response;
use stdClass;

/** Dokument einer kommunalen Sammlung mit Fassungen, Text und Unterschied zur Fassung davor (CX9, CX10). */
final class DokumentController extends Controller
{
    public function show(string $dokument, ?string $fassung = null): Response
    {
        $act = self::act($dokument);
        $versions = self::versions($act->id);
        $version = $fassung === null ? ($versions->first(fn (stdClass $v): bool => $v->status === 'current') ?? $versions->first()) : $versions->firstWhere('id', $fassung);
        abort_if($version === null, 404);
        $after = $versions->skipUntil(fn (stdClass $v): bool => $v->id === $version->id)->skip(1);
        $previous = $version->text_markdown === null ? null : $after->first(fn (stdClass $v): bool => $v->text_markdown !== null);

        return $this->page('dokument', [], [
            'dokument' => [
                'vid' => $act->act_key, 'titel' => $act->title, 'nummer' => $act->order_number, 'org' => $act->publisher_key, 'orgname' => $act->publisher,
            ],
            'fassung' => $version->id,
            'fassungen' => $versions->map(fn (stdClass $v): array => [
                'id' => $v->id, 'label' => $v->label, 'status' => $v->status, 'seit' => Felder::displayDate($v->valid_from), 'bis' => Felder::displayDate($v->valid_until),
                'veroeffentlicht' => Felder::displayDate($v->published_on), 'url' => $v->file_url, 'text' => $v->text_markdown !== null,
            ])->values()->all(),
            'hinweis' => $version->text_origin !== 'publisher' || $act->text_notice,
            'erstellt' => $version->text_origin === 'generated',
            'text' => $version->text_markdown === null ? null : [
                'text' => $version->text_markdown,
                'delta' => $previous === null ? null : Cache::remember('codex:unterschied:'.hash('xxh128', "{$previous->text_markdown}\0{$version->text_markdown}"), now()->addDays(30),
                    fn (): array => Textvergleich::compare($previous->text_markdown, $version->text_markdown)),
            ],
            'vorher' => $previous?->label,
        ]);
    }

    public function markdown(string $dokument, string $fassung): Download
    {
        $version = self::versions(self::act($dokument)->id)->firstWhere('id', $fassung);
        abort_if($version?->text_markdown === null, 404);

        return response($version->text_markdown, 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.str($dokument)->slug('-', 'de').'.md"',
        ]);
    }

    private static function act(string $key): stdClass
    {
        return DB::table('legal_acts')->join('publishers', 'publishers.id', '=', 'publisher_id')->where('act_key', $key)->where('level', 'municipal')
            ->whereNull('legal_acts.deleted_at')->whereNull('publishers.deleted_at')
            ->first(['legal_acts.id', 'act_key', 'title', 'order_number', 'publisher_key', 'publishers.name as publisher', 'text_notice']) ?? abort(404);
    }

    /** @return Collection<int, stdClass> publizierte Fassungen, neueste zuerst */
    private static function versions(string $act): Collection
    {
        return DB::table('act_versions')->where('legal_act_id', $act)->where('status', '<>', 'draft')
            ->orderByRaw("status = 'current' desc, valid_from desc nulls last, position")->get();
    }
}
