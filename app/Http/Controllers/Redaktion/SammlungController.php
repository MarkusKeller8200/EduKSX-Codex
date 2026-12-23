<?php

namespace App\Http\Controllers\Redaktion;

use App\Bestand\Felder;
use App\Http\Controllers\Controller;
use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use App\Models\Rubrik;
use App\Sammlung\Ablage;
use App\Sammlung\EigenesCss;
use App\Sammlung\Erlasse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Redaktion der eigenen Sammlung: Rubriken, Erlasse, Fassungen und eigenes CSS (CDX-F-16, CX4). */
final class SammlungController extends Controller
{
    /** Dokumentarten kommunaler Sammlungen (act_type) */
    private const TYPES = [
        'municipal_act' => 'Gemeindeerlass', 'authority_act' => 'Behördenerlass', 'contract' => 'Vertrag', 'zoning_plan' => 'Raumplan',
        'non_legislative' => 'nicht rechtsetzend', 'not_in_collection' => 'gehört nicht in die Rechtssammlung', 'unclear' => 'unklar',
    ];

    private const CLASSES = ['A' => 'A – Rechtserlass', 'A/B' => 'A/B', 'B' => 'B – verbindliches Führungsdokument', 'C' => 'C – ergänzendes Dokument', 'none' => 'keiner', 'unclear' => 'unklar'];

    public function __construct(private readonly Erlasse $acts) {}

    public function show(string $org): Response
    {
        $publisher = $this->publisher($org);
        $versions = Fassung::query()->whereIn('legal_act_id', Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->select('id'))
            ->orderByRaw("array_position(array['draft','current','superseded','repealed'], status), valid_from desc nulls last")->get()->groupBy('legal_act_id');

        return Inertia::render('redaktion/sammlung', [
            'sammlung' => ['key' => $publisher->publisher_key, 'name' => $publisher->name, 'website' => $publisher->getAttribute('website_url'), 'css' => (string) $publisher->getAttribute('embed_css')],
            'rubriken' => Rubrik::query()->where('publisher_id', $publisher->id)->orderBy('position')->get(['id', 'parent_id', 'number', 'title'])->toArray(),
            'erlasse' => Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->orderBy('position')->orderBy('title')->get()->map(fn (Erlass $a): array => [
                ...$a->only(['id', 'section_id', 'title', 'order_number', 'act_type', 'document_class', 'act_key']),
                'fassungen' => ($versions->get($a->id) ?? collect())->map(fn (Fassung $v): array => [
                    ...$v->only(['id', 'label', 'status', 'valid_from', 'valid_until', 'file_size', 'file_url']), 'text' => $v->getAttribute('text_markdown') !== null,
                ])->values()->all(),
            ])->all(),
            'arten' => self::TYPES, 'klassen' => self::CLASSES, 'stufen' => Fassung::STATUSES,
            'hinweise' => EigenesCss::warnings((string) $publisher->getAttribute('embed_css')),
        ]);
    }

    /** Leere Sammlung für einen Schulträger, der den Codex als Rechtssammlung nutzen will */
    public function create(Request $request): RedirectResponse
    {
        Gate::authorize('shared_content.edit');
        $data = $request->validate(['traeger' => ['required', 'string'], 'website' => ['nullable', 'url:https', 'max:300']]);
        [$kind, $id] = array_pad(explode(':', $data['traeger'], 2), 2, '');
        abort_unless(in_array($kind, ['sg', 'eg'], true), 422);
        $owner = DB::table($kind === 'sg' ? 'school_communities' : 'municipalities')->where('name', $id)->first();
        abort_if($owner === null, 422);
        $key = ($kind === 'sg' ? 'sg-' : 'pg-').str($owner->short_name ?? $owner->name)->slug('-', 'de');
        if (Publisher::query()->where('publisher_key', $key)->orWhere($kind === 'sg' ? 'school_community_id' : 'municipality_id', $owner->id)->exists()) {
            throw ValidationException::withMessages(['traeger' => 'Für diesen Schulträger gibt es schon eine Sammlung.']);
        }
        $type = $kind === 'sg' ? Felder::fromColumn('sgtyp', $owner->community_type) : 'Politische Gemeinde';
        $publisher = Publisher::query()->create([
            'publisher_key' => $key, 'level' => 'municipal', 'publisher_type' => $type, 'name' => $kind === 'sg' ? $owner->name : "Politische Gemeinde {$owner->name}",
            'short_name' => $owner->short_name ?? $owner->name, 'district' => $owner->district, 'seat' => $owner->seat ?? $owner->name,
            'website_url' => $data['website'] ?? null, $kind === 'sg' ? 'school_community_id' : 'municipality_id' => $owner->id,
            'captured_on' => now()->toDateString(), 'position' => 1 + (int) Publisher::query()->max('position'), 'created_by_id' => $request->user()?->getAuthIdentifier(),
        ]);

        return redirect()->route('redaktion.sammlung', $publisher->publisher_key)->with('status', "Die Sammlung «{$publisher->name}» ist angelegt.");
    }

    public function storeSection(Request $request, string $org): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $data = $this->section($request, $publisher);
        Rubrik::query()->create([...$data, 'publisher_id' => $publisher->id, 'position' => 1 + (int) $this->siblings($publisher, $data['parent_id'])->max('position')]);

        return back()->with('status', 'Die Rubrik ist angelegt.');
    }

    public function updateSection(Request $request, string $org, string $id): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $section = $this->find($publisher, $id);
        $data = $this->section($request, $publisher);
        for ($up = $data['parent_id']; $up !== null; $up = $this->find($publisher, $up)->parent_id) {
            if ($up === $section->id) {
                throw ValidationException::withMessages(['parent_id' => 'Eine Rubrik kann nicht in sich selbst liegen.']);
            }
        }
        $section->update($data);

        return back()->with('status', 'Die Rubrik ist gespeichert.');
    }

    public function moveSection(Request $request, string $org, string $id): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $section = $this->find($publisher, $id);
        $step = $request->validate(['richtung' => ['required', Rule::in([-1, 1])]])['richtung'];
        DB::transaction(function () use ($publisher, $section, $step): void {
            $order = $this->siblings($publisher, $section->parent_id)->orderBy('position')->orderBy('id')->get()->all();
            $at = (int) array_find_key($order, fn (Rubrik $r): bool => $r->is($section));
            $to = $at + (int) $step;
            if (isset($order[$to])) {
                [$order[$at], $order[$to]] = [$order[$to], $order[$at]];
            }
            foreach ($order as $position => $row) {
                $row->update(['position' => $position]);
            }
        });

        return back();
    }

    public function destroySection(string $org, string $id): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $section = $this->find($publisher, $id);
        if (Rubrik::query()->where('parent_id', $section->id)->exists() || Erlass::query()->where('section_id', $section->id)->whereNull('deleted_at')->exists()) {
            throw ValidationException::withMessages(['rubrik' => 'Nur leere Rubriken lassen sich löschen.']);
        }
        $section->delete();

        return back()->with('status', 'Die Rubrik ist gelöscht.');
    }

    public function storeAct(Request $request, string $org): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $act = $this->act($request, $publisher);
        $this->acts->create($publisher, $act, $this->version($request), $request->boolean('publizieren'), $request->boolean('trotzdem'), $this->userId($request));

        return back()->with('status', $request->boolean('publizieren') ? 'Der Erlass ist publiziert.' : 'Der Erlass ist als Entwurf gespeichert.');
    }

    public function updateAct(Request $request, string $org, string $id): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $act = $this->findAct($publisher, $id);
        $data = $this->act($request, $publisher);
        // Angaben aus der Übernahme gelten vor den Spalten; was die Redaktion ändert, muss dort weg
        $extra = array_diff_key(Felder::json($act->getAttribute('extra')), ['titel' => 1, 'nummer' => 1, 'art' => 1, 'typ' => 1, 'original_titel' => 1]);
        $act->update([...$data, 'extra' => json_encode((object) $extra, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'document_class_reviewed' => true, 'updated_by_id' => $this->userId($request)]);

        return back()->with('status', 'Der Erlass ist gespeichert.');
    }

    public function destroyAct(Request $request, string $org, string $id): RedirectResponse
    {
        $act = $this->findAct($this->publisher($org), $id);
        if (Fassung::query()->where('legal_act_id', $act->id)->where('status', '<>', 'draft')->exists()) {
            throw ValidationException::withMessages(['erlass' => 'Publizierte Erlasse werden aufgehoben, nicht gelöscht.']);
        }
        $act->update(['deleted_at' => now(), 'deleted_by_id' => $this->userId($request)]);

        return back()->with('status', 'Der Entwurf ist gelöscht.');
    }

    public function repeal(Request $request, string $org, string $id): RedirectResponse
    {
        $act = $this->findAct($this->publisher($org), $id);
        $this->acts->repeal($act, $request->validate(['aufgehoben_per' => ['required', 'date_format:Y-m-d']])['aufgehoben_per']);

        return back()->with('status', "«{$act->title}» ist aufgehoben und steht nicht mehr in der Sammlung.");
    }

    public function storeVersion(Request $request, string $org, string $id): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $this->acts->addVersion($publisher, $this->findAct($publisher, $id), $this->version($request), $request->boolean('publizieren'));

        return back()->with('status', $request->boolean('publizieren') ? 'Die neue Fassung ist publiziert.' : 'Die neue Fassung ist als Entwurf gespeichert.');
    }

    public function publish(string $org, string $id, string $version): RedirectResponse
    {
        $this->acts->publish($this->findVersion($org, $id, $version));

        return back()->with('status', 'Die Fassung ist publiziert.');
    }

    public function destroyVersion(string $org, string $id, string $version): RedirectResponse
    {
        $draft = $this->findVersion($org, $id, $version);
        if ($draft->status !== 'draft') {
            throw ValidationException::withMessages(['fassung' => 'Publizierte Fassungen bleiben erhalten.']);
        }
        if (Fassung::query()->where('legal_act_id', $draft->legal_act_id)->count() === 1) {
            throw ValidationException::withMessages(['fassung' => 'Das ist die einzige Fassung. Bitte den ganzen Entwurf löschen.']);
        }
        $draft->delete();

        return back()->with('status', 'Der Entwurf ist gelöscht.');
    }

    public function css(Request $request, string $org): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $css = trim((string) $request->string('css'));
        $errors = EigenesCss::errors($css, $publisher->getAttribute('website_url'));
        if ($errors !== []) {
            throw ValidationException::withMessages(['css' => implode(' ', $errors)]);
        }
        $publisher->update(['embed_css' => $css === '' ? null : $css, 'updated_by_id' => $this->userId($request)]);

        return back()->with('status', 'Das CSS für die Einbettung ist gespeichert.');
    }

    private function publisher(string $key): Publisher
    {
        $publisher = Publisher::query()->where('publisher_key', $key)->where('level', 'municipal')->whereNull('deleted_at')->firstOrFail();
        Gate::authorize('publisher.edit', $publisher->id);

        return $publisher;
    }

    private function find(Publisher $publisher, string $id): Rubrik
    {
        return Rubrik::query()->where('publisher_id', $publisher->id)->whereKey($id)->firstOrFail();
    }

    private function findAct(Publisher $publisher, string $id): Erlass
    {
        return Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->whereKey($id)->firstOrFail();
    }

    private function findVersion(string $org, string $act, string $id): Fassung
    {
        return Fassung::query()->where('legal_act_id', $this->findAct($this->publisher($org), $act)->id)->whereKey($id)->firstOrFail();
    }

    /** @return Builder<Rubrik> */
    private function siblings(Publisher $publisher, ?string $parent): Builder
    {
        return Rubrik::query()->where('publisher_id', $publisher->id)->where('parent_id', $parent);
    }

    /** @return array{title: string, number: string|null, parent_id: string|null} */
    private function section(Request $request, Publisher $publisher): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'number' => ['nullable', 'string', 'max:30'],
            'parent_id' => ['nullable', 'uuid', Rule::exists('sections', 'id')->where('publisher_id', $publisher->id)],
        ]);

        return ['title' => $data['title'], 'number' => $data['number'] ?? null, 'parent_id' => $data['parent_id'] ?? null];
    }

    /** @return array<string, mixed> */
    private function act(Request $request, Publisher $publisher): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:300'], 'order_number' => ['nullable', 'string', 'max:40'],
            'section_id' => ['required', 'uuid', Rule::exists('sections', 'id')->where('publisher_id', $publisher->id)],
            'act_type' => ['required', Rule::in(array_keys(self::TYPES))], 'document_class' => ['required', Rule::in(array_keys(self::CLASSES))],
        ]);

        return ['order_number' => null, ...$data];
    }

    /** @return array<string, mixed> */
    private function version(Request $request): array
    {
        $data = $request->validate([
            'datei' => ['required', 'file', 'mimetypes:application/pdf', 'max:'.Ablage::MAX_KILOBYTES],
            'textdatei' => ['nullable', 'file', 'extensions:md,markdown,txt', 'max:2048'],
            'label' => ['nullable', 'string', 'max:80'], 'valid_from' => ['nullable', 'date_format:Y-m-d'], 'published_on' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $text = $request->file('textdatei')?->get() ?: null;
        if ($text !== null && (! mb_check_encoding($text, 'UTF-8') || str_contains($text, "\0"))) {
            throw ValidationException::withMessages(['textdatei' => 'Die Textfassung muss eine Textdatei in UTF-8 sein.']);
        }
        $from = $data['valid_from'] ?? null;

        return [
            ...Ablage::store($data['datei']),
            'label' => ($data['label'] ?? null) ?: ($from !== null ? 'Stand '.Felder::displayDate($from) : 'Stand '.now()->format('d.m.Y')),
            'valid_from' => $from, 'published_on' => $data['published_on'] ?? null, 'date_origin' => $from !== null ? 'Redaktion' : null, 'text_markdown' => $text,
        ];
    }

    private function userId(Request $request): ?string
    {
        return $request->user()?->id;
    }
}
