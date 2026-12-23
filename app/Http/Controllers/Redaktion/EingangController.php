<?php

namespace App\Http\Controllers\Redaktion;

use App\Fachlogik\Textvergleich;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Models\Eingang;
use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use App\Models\Rubrik;
use App\Sammlung\Ablage;
use App\Sammlung\Eingangskorb;
use App\Sammlung\Muster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as Download;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Eingangskorb der Sammlung (#34): Dateien ablegen, Vorschläge bestätigen, gesammelt freigeben, zurücknehmen. */
final class EingangController extends Controller
{
    use GehoertZurSammlung;

    /** So lange lassen sich eingeordnete Dokumente hier noch zurücknehmen */
    private const DAYS = 30;

    public function __construct(private readonly Eingangskorb $inbox) {}

    public function show(string $org): Response
    {
        $publisher = $this->publisher($org);
        $pending = Eingang::query()->where('publisher_id', $publisher->id)->where('status', 'pending')->orderBy('created_at')->orderBy('file_name')->get();
        $filed = Eingang::query()->where('publisher_id', $publisher->id)->where('status', 'filed')->whereNotNull('act_version_id')->where('decided_at', '>', now()->subDays(self::DAYS))->orderByDesc('decided_at')->limit(200)->get();
        $versions = Fassung::query()->whereKey($filed->pluck('act_version_id'))->get()->keyBy('id');

        return Inertia::render('redaktion/eingang', [
            'sammlung' => ['key' => $publisher->publisher_key, 'name' => $publisher->name, 'modus' => $publisher->getAttribute('intake_mode'), 'hinweis' => (bool) $publisher->getAttribute('text_notice')],
            'offen' => $pending->map(fn (Eingang $e): array => [
                ...$e->only(['id', 'file_name', 'reason', 'title', 'order_number', 'section_id', 'act_type', 'document_class', 'valid_from', 'resolved_on', 'issuer', 'legal_act_id', 'template_entry_id']),
                'text' => $e->text_markdown !== null ? 'geliefert' : ($e->text_draft !== null ? 'ausgelesen' : null), 'unterschied' => $this->difference($e),
            ])->all(),
            'eingeordnet' => $filed->map(fn (Eingang $e): array => [
                ...$e->only(['id', 'file_name', 'reason', 'title', 'auto_filed']), 'status' => $versions->get((string) $e->act_version_id)->status ?? 'draft', 'am' => $e->getAttribute('decided_at'),
                'fassung' => $versions->get((string) $e->act_version_id)?->label,
            ])->all(),
            'rubriken' => Rubrik::query()->where('publisher_id', $publisher->id)->orderBy('position')->get(['id', 'parent_id', 'number', 'title'])->toArray(),
            'erlasse' => Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->orderBy('title')->get()->map(fn (Erlass $a): array => ['id' => $a->id, 'titel' => trim("{$a->getAttribute('order_number')} {$a->title}")])->all(),
            'muster' => Muster::entries()->map(fn ($m): array => ['id' => $m->id, 'titel' => "{$m->number} {$m->title}"])->all(),
            'arten' => SammlungController::TYPES, 'klassen' => SammlungController::CLASSES,
        ]);
    }

    /** Eine Datei je Anfrage; so zeigt der Browser den Fortschritt, und eine zu grosse Datei hält die übrigen nicht auf. */
    public function store(Request $request, string $org): JsonResponse
    {
        $publisher = $this->publisher($org);
        $request->validate(['datei' => ['required', 'file', 'max:'.Ablage::MAX_KILOBYTES], 'text' => ['nullable', 'file', 'max:2048']],
            ['datei.*' => 'Die Datei fehlt oder ist grösser als 25 MB.', 'text.*' => 'Die Markdown-Datei ist grösser als 2 MB.']);
        $file = $request->file('datei');
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        set_time_limit(300);
        $result = str_ends_with(strtolower($name), '.zip')
            ? $this->inbox->takeZip($publisher, (string) $file->getRealPath(), $request->user()?->id)
            : [$this->inbox->take($publisher, $name, (string) $file->get(), $request->file('text')?->get() ?: null, 'upload', $request->user()?->id)];

        return response()->json(['dateien' => $result]);
    }

    public function file(Request $request, string $org, string $id): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $item = $this->find($publisher, $id);
        $data = $request->validate([
            'legal_act_id' => ['nullable', 'uuid', Rule::exists('legal_acts', 'id')->where('publisher_id', $publisher->id)->whereNull('deleted_at')],
            'title' => ['required_without:legal_act_id', 'nullable', 'string', 'max:300'], 'order_number' => ['nullable', 'string', 'max:40'],
            'section_id' => ['required_without:legal_act_id', 'nullable', 'uuid', Rule::exists('sections', 'id')->where('publisher_id', $publisher->id)],
            'act_type' => ['required', Rule::in(array_keys(SammlungController::TYPES))], 'document_class' => ['required', Rule::in(array_keys(SammlungController::CLASSES))],
            'valid_from' => ['nullable', 'date_format:Y-m-d'], 'template_entry_id' => ['nullable', 'uuid', Rule::exists('template_entries', 'id')->whereNull('deleted_at')],
        ], ['section_id.required_without' => 'Bitte eine Rubrik wählen.', 'title.required_without' => 'Bitte einen Titel angeben.']);
        $item->update([...array_diff_key($data, ['title' => 1]), 'title' => $data['title'] ?? $item->title]);
        $this->inbox->file($item, $request->boolean('trotzdem'), false, $request->user()?->id);
        if (! $request->boolean('publizieren')) {
            return back()->with('status', "«{$item->title}» ist als Entwurf eingeordnet.");
        }
        $this->inbox->publish($item);

        return back()->with('status', "«{$item->title}» ist publiziert.");
    }

    public function publish(string $org, string $id): RedirectResponse
    {
        $item = $this->find($this->publisher($org), $id);
        $this->inbox->publish($item);

        return back()->with('status', "«{$item->title}» ist publiziert.");
    }

    /** Alle eingeordneten Entwürfe aus dem Eingangskorb auf einmal (CX16) */
    public function publishAll(string $org): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $done = 0;
        $errors = [];
        $drafts = Eingang::query()->where('publisher_id', $publisher->id)->where('status', 'filed')->whereIn('act_version_id', Fassung::query()->where('status', 'draft')->select('id'))->orderBy('decided_at')->get();
        foreach ($drafts as $item) {
            try {
                $this->inbox->publish($item);
                $done++;
            } catch (ValidationException $e) {
                $errors[] = "{$item->title}: {$e->getMessage()}";
            }
        }
        $response = back()->with('status', $done === 1 ? 'Ein Dokument ist publiziert.' : "{$done} Dokumente sind publiziert.");

        return $errors === [] ? $response : $response->withErrors(['eingang' => implode(' ', $errors)]);
    }

    public function undo(Request $request, string $org, string $id): RedirectResponse
    {
        $this->inbox->undo($this->find($this->publisher($org), $id), $request->user()?->id);

        return back()->with('status', 'Die Einordnung ist zurückgenommen. Das Dokument liegt wieder im Eingangskorb.');
    }

    public function destroy(string $org, string $id): RedirectResponse
    {
        $this->inbox->discard($this->find($this->publisher($org), $id));

        return back()->with('status', 'Das Dokument ist verworfen.');
    }

    public function settings(Request $request, string $org): RedirectResponse
    {
        $data = $request->validate(['modus' => ['required', Rule::in(['file', 'publish'])], 'hinweis' => ['required', 'boolean']]);
        $this->publisher($org)->update(['intake_mode' => $data['modus'], 'text_notice' => $data['hinweis'], 'updated_by_id' => $request->user()?->id]);

        return back()->with('status', 'Die Einstellung ist gespeichert.');
    }

    public function pdf(string $org, string $id): Download
    {
        $item = $this->find($this->publisher($org), $id);

        return response(Ablage::read($item->storage_reference) ?? abort(404), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="eingang.pdf"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', ContentSecurityPolicy::EMBEDDABLE => '1',
        ]);
    }

    private function find(Publisher $publisher, string $id): Eingang
    {
        return Eingang::query()->where('publisher_id', $publisher->id)->whereKey($id)->firstOrFail();
    }

    /** @return array{neu: int, gestrichen: int, geaendert: int}|null Umfang der Änderung gegenüber der geltenden Fassung, wenn beide Texte da sind */
    private function difference(Eingang $item): ?array
    {
        $new = $item->text_markdown ?? $item->text_draft;
        $old = $item->legal_act_id === null || $new === null ? null : Fassung::query()->where('legal_act_id', $item->legal_act_id)->where('status', 'current')->value('text_markdown');

        return is_string($old) ? Textvergleich::compare($old, (string) $new)['zusammenfassung'] : null;
    }
}
