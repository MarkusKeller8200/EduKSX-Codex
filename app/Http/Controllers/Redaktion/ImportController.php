<?php

namespace App\Http\Controllers\Redaktion;

use App\Http\Controllers\Controller;
use App\Models\Inhaltsaenderung;
use App\Models\Inhaltsimport;
use App\Models\User;
use App\Pflege\Format;
use App\Pflege\Freigabe;
use App\Pflege\Lieferung;
use App\Pflege\Tabellen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Import und Freigabe: Datei prüfen, als Entwurf übernehmen, je Eintrag veröffentlichen oder ablehnen (CDX-F-20 bis 24). */
final class ImportController extends Controller
{
    public function index(): Response
    {
        $page = Inhaltsimport::query()->withCount(['items as entwuerfe' => fn ($q) => $q->where('publication_status', 'draft')])->orderByDesc('created_at')->orderByDesc('id')->paginate(25);
        $names = User::query()->whereIn('id', $page->pluck('created_by_id')->filter())->pluck('name', 'id');

        return Inertia::render('redaktion/importe', [
            'importe' => $page->through(fn (Inhaltsimport $i): array => [...self::head($i), 'entwuerfe' => (int) $i->getAttribute('entwuerfe'), 'von' => $names[$i->created_by_id] ?? null]),
            'teile' => array_map(fn (array $t): string => $t['label'], Format::TYPES),
        ]);
    }

    public function store(Request $request, Lieferung $delivery): RedirectResponse
    {
        $request->validate(['datei' => ['required', 'file', 'max:20480'], 'art' => [Rule::in(['datei', 'ai_research'])], 'notiz' => ['nullable', 'string', 'max:5000']]);
        $file = $request->file('datei');
        ['bundle' => $bundle, 'kind' => $kind] = Tabellen::read($file);
        $import = $delivery->submit($bundle, false, [
            'source_kind' => $request->input('art') === 'ai_research' ? 'ai_research' : $kind, 'file_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'file_sha256' => hash_file('sha256', (string) $file->getRealPath()) ?: null, 'research_note' => $request->input('notiz'),
        ], $this->user($request)->id);

        return redirect()->route('redaktion.import', $import->id);
    }

    public function show(string $id): Response
    {
        $import = $this->find($id);
        $deciders = User::query()->whereIn('id', $import->items->pluck('decided_by_id')->filter())->pluck('name', 'id');

        return Inertia::render('redaktion/import', [
            'import' => [...self::head($import), 'notiz' => $import->research_note, 'pruefsumme' => $import->file_sha256],
            'eintraege' => $import->items->reject(fn (Inhaltsaenderung $i): bool => $i->action === 'unchanged' && $i->outcome === 'ok')->map(fn (Inhaltsaenderung $i): array => [
                'id' => $i->id, 'art' => Format::TYPES[$i->listKey()]['label'], 'schluessel' => $i->content_key, 'titel' => self::title($i), 'aktion' => $i->action,
                'ergebnis' => $i->outcome, 'meldungen' => $i->messageList(), 'aenderungen' => $i->changes, 'stand' => $i->publication_status,
                'entschieden' => $i->decided_at?->timezone('Europe/Zurich')->format('d.m.Y H:i'), 'von' => $deciders[$i->decided_by_id] ?? null,
            ])->values()->all(),
            'unveraendert' => $import->items->where('action', 'unchanged')->where('outcome', 'ok')->count(),
        ]);
    }

    public function apply(Request $request, string $id, Lieferung $delivery): RedirectResponse
    {
        $applied = $delivery->applyDryRun($this->find($id), $this->user($request)->id);

        return redirect()->route('redaktion.import', $applied->id)->with('status', 'Als Entwurf übernommen. Öffentlich wird erst, was Sie veröffentlichen.');
    }

    /** Ausgewählte Entwürfe veröffentlichen oder ablehnen; Hierarchien zuerst, weil Themen auf sie verweisen */
    public function decide(Request $request, string $id, Freigabe $release): RedirectResponse
    {
        $data = $request->validate(['entscheid' => ['required', Rule::in(['veroeffentlichen', 'ablehnen'])], 'eintraege' => ['required', 'array', 'min:1', 'max:10000'], 'eintraege.*' => ['uuid'], 'notiz' => ['nullable', 'string', 'max:500']]);
        $items = Inhaltsaenderung::query()->where('content_import_id', $this->find($id)->id)->whereKey($data['eintraege'])->orderBy('position')->get();
        DB::transaction(function () use ($items, $data, $release, $request): void {
            foreach ($items as $item) {
                $data['entscheid'] === 'veroeffentlichen' ? $release->publish($item, $this->user($request), $data['notiz'] ?? null) : $release->reject($item, $this->user($request));
            }
        });
        $count = $items->count() === 1 ? 'Ein Eintrag' : "{$items->count()} Einträge";

        return back()->with('status', $count.($data['entscheid'] === 'veroeffentlichen' ? ' veröffentlicht.' : ' abgelehnt.'));
    }

    private function find(string $id): Inhaltsimport
    {
        return Inhaltsimport::query()->whereKey($id)->firstOrFail();
    }

    private function user(Request $request): User
    {
        return $request->user() ?? abort(401);
    }

    private static function title(Inhaltsaenderung $item): string
    {
        $data = $item->payload ?? [];

        return (string) ($data['title'] ?? $data['document'] ?? $item->content_key);
    }

    /** @return array<string, mixed> */
    private static function head(Inhaltsimport $i): array
    {
        return ['id' => $i->id, 'herkunft' => Inhaltsimport::SOURCES[$i->source_kind], 'datei' => $i->file_name, 'modus' => $i->mode, 'status' => $i->status,
            'statustext' => Inhaltsimport::STATUSES[$i->status], 'am' => $i->created_at->timezone('Europe/Zurich')->format('d.m.Y H:i'), 'summe' => $i->summary];
    }
}
