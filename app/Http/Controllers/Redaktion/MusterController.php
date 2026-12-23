<?php

namespace App\Http\Controllers\Redaktion;

use App\Http\Controllers\Controller;
use App\Models\Erlass;
use App\Models\Mustereintrag;
use App\Sammlung\Muster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Mustersystematik für die eigene Sammlung: zuordnen, «haben wir nicht», wieder öffnen (#36, CX6, CX7). */
final class MusterController extends Controller
{
    use GehoertZurSammlung;

    public function show(string $org): Response
    {
        $publisher = $this->publisher($org);

        return Inertia::render('redaktion/muster', [
            'sammlung' => ['key' => $publisher->publisher_key, 'name' => $publisher->name],
            'eintraege' => Muster::overview($publisher),
            'erlasse' => Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->orderBy('title')->get()
                ->map(fn (Erlass $a): array => ['id' => $a->id, 'titel' => trim("{$a->getAttribute('order_number')} {$a->title}"), 'frei' => $a->getAttribute('template_entry_id') === null])->all(),
        ]);
    }

    public function assign(Request $request, string $org, string $entry): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $data = $request->validate(['erlass' => ['required', 'uuid'], 'uebernehmen' => ['boolean']]);
        $target = $this->entry($entry);
        Muster::assign($publisher, $target, $this->findAct($publisher, $data['erlass']), $request->boolean('uebernehmen'), $request->user()?->id);

        return back()->with('status', "Zugeordnet zu «{$target->number} {$target->title}».");
    }

    /** Alle Vorschläge, bei denen genau ein Erlass passt */
    public function assignAll(Request $request, string $org): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $count = DB::transaction(function () use ($publisher, $request): int {
            $count = 0;
            foreach (Muster::overview($publisher) as $e) {
                if ($e['stand'] === 'offen' && count($e['vorschlag']) === 1) {
                    Muster::assign($publisher, $this->entry($e['id']), $this->findAct($publisher, $e['vorschlag'][0]), false, $request->user()?->id);
                    $count++;
                }
            }

            return $count;
        });

        return back()->with('status', $count === 1 ? 'Ein Vorschlag ist übernommen.' : "{$count} Vorschläge sind übernommen.");
    }

    public function exclude(Request $request, string $org, string $entry): RedirectResponse
    {
        $publisher = $this->publisher($org);
        abort_if(Erlass::query()->where('publisher_id', $publisher->id)->where('template_entry_id', $entry)->whereNull('deleted_at')->exists(), 409);
        Muster::exclude($publisher, $this->entry($entry), $request->user()?->id);

        return back();
    }

    public function reopen(string $org, string $entry): RedirectResponse
    {
        Muster::reopen($this->publisher($org), $this->entry($entry));

        return back();
    }

    private function entry(string $id): Mustereintrag
    {
        return Mustereintrag::query()->where('content_status', 'published')->whereNull('deleted_at')->whereKey($id)->firstOrFail();
    }
}
