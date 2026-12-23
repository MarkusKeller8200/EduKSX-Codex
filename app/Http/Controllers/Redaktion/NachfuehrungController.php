<?php

namespace App\Http\Controllers\Redaktion;

use App\Bestand\Felder;
use App\Fachlogik\Textvergleich;
use App\Http\Controllers\Controller;
use App\Models\Fassung;
use App\Nachfuehrung\Nachfuehrung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

/** Neue Fassungen von Bund und Kanton prüfen und freigeben (#41) */
final class NachfuehrungController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('redaktion/nachfuehrung', [
            'fassungen' => Nachfuehrung::pending()->with('act')->get()->map(self::row(...))->all(),
            'lauf' => Cache::get(Nachfuehrung::LAST),
        ]);
    }

    public function show(string $id): Response
    {
        $version = $this->find($id);
        $text = $version->text_markdown ?? $version->text_draft;
        $before = $text === null ? null : Fassung::query()->where('legal_act_id', $version->legal_act_id)->where('valid_from', '<', $version->valid_from)->where('status', '<>', 'draft')->whereNotNull('text_markdown')->orderByDesc('valid_from')->first();

        return Inertia::render('redaktion/nachfuehrung-fassung', [
            'fassung' => self::row($version), 'text' => $text === null ? null : ['text' => $text, 'delta' => $before === null ? null : Textvergleich::compare((string) $before->text_markdown, $text)],
            'davor' => $before?->label, 'ausgelesen' => $version->text_draft !== null,
        ]);
    }

    public function accept(Request $request, string $id, Nachfuehrung $updates): RedirectResponse
    {
        $version = $this->find($id);
        $reviews = $updates->accept($version, $request->boolean('text'), $request->user()?->id);

        return redirect()->route('redaktion.nachfuehrung')->with('status', "Die Fassung ist freigegeben. {$reviews} neue Prüfaufträge für Gemeinden.");
    }

    public function reject(string $id, Nachfuehrung $updates): RedirectResponse
    {
        $updates->reject($this->find($id));

        return redirect()->route('redaktion.nachfuehrung')->with('status', 'Die Fassung ist abgelehnt und wird nicht mehr vorgeschlagen.');
    }

    private function find(string $id): Fassung
    {
        return Nachfuehrung::pending()->with('act')->whereKey($id)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private static function row(Fassung $v): array
    {
        $found = Felder::json($v->getAttribute('extra'))['nachfuehrung'] ?? [];

        return ['id' => $v->id, 'fundstelle' => $v->act?->getAttribute('citation'), 'titel' => $v->act?->title, 'fassung' => $v->label, 'ab' => Felder::displayDate($v->valid_from), 'original' => $v->getAttribute('source_url'),
            'gefunden' => Felder::displayDate($found['gefunden'] ?? null), 'unterschied' => $found['unterschied'] ?? null, 'text' => $v->text_markdown !== null ? 'amtlich' : ($v->text_draft !== null ? 'ausgelesen' : null)];
    }
}
