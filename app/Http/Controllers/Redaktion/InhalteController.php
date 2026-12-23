<?php

namespace App\Http\Controllers\Redaktion;

use App\Http\Controllers\Controller;
use App\Pflege\Format;
use App\Pflege\Lieferung;
use App\Pflege\Paket;
use App\Pflege\Pruefung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Hierarchien, Themen, Pflichtkatalog und Rechtsgrundlagen von Hand pflegen (CDX-F-19). Gespeichert wird wie beim Import
 * als Entwurf: So gelten dieselbe Prüfung, derselbe Vergleich und dieselbe Freigabe.
 */
final class InhalteController extends Controller
{
    public function index(string $liste): Response
    {
        $this->assertList($liste);

        return Inertia::render('redaktion/inhalte', [
            'liste' => $liste, 'name' => Format::TYPES[$liste]['label'], 'teile' => array_map(fn (array $t): string => $t['label'], Format::TYPES),
            'eintraege' => array_values(array_map(fn (array $e): array => [
                'key' => (string) $e[Format::TYPES[$liste]['key']], 'titel' => (string) ($e['title'] ?? $e['document'] ?? ''),
                'zusatz' => (string) ($e['hierarchy_group'] ?? $e['category_title'] ?? $e['citation'] ?? (['parents' => 'Eltern', 'school_leaders' => 'Schulleitung'][$e['audience'] ?? ''] ?? '')),
            ], Paket::entries($liste))),
        ]);
    }

    /** Ohne Schlüssel: neuer Eintrag. Schlüssel können Schrägstriche enthalten, darum als Parameter. */
    public function edit(Request $request, string $liste): Response
    {
        $this->assertList($liste);
        $key = $request->query('schluessel');
        $entry = is_string($key) ? Paket::entry($liste, $key) : [];
        abort_if($entry === null, 404);

        return Inertia::render('redaktion/inhalt', [
            'liste' => $liste, 'name' => Format::TYPES[$liste]['label'], 'schluesselfeld' => Format::TYPES[$liste]['key'], 'eintrag' => (object) $entry, 'neu' => $entry === [],
            'felder' => Format::FIELDS, 'werte' => ['act_type' => Format::ACT_TYPES, 'relation_type' => Format::RELATION_TYPES, 'document_class' => array_combine(Format::DOCUMENT_CLASSES, ['A', 'A/B', 'B', 'C', 'keiner', 'unklar']), 'audience' => ['parents' => 'Eltern', 'school_leaders' => 'Schulleitung']],
        ]);
    }

    public function save(Request $request, string $liste, Lieferung $delivery): RedirectResponse
    {
        $this->assertList($liste);
        $data = $request->validate(['eintrag' => ['required', 'array'], 'notiz' => ['nullable', 'string', 'max:2000']]);
        $entry = Format::canonical($liste, $data['eintrag']);
        $check = (new Pruefung)->check($liste, $entry);
        if ($check['outcome'] === 'error') {
            throw ValidationException::withMessages(['eintrag' => $check['messages']]);
        }
        $import = $delivery->submit(['format_version' => Format::VERSION, $liste => [$entry]], true, ['source_kind' => 'manual', 'research_note' => $data['notiz'] ?? null], $request->user()?->id);
        $item = $import->items()->firstOrFail();

        return $item->action === 'unchanged'
            ? back()->with('status', 'Es hat sich nichts geändert.')
            : redirect()->route('redaktion.import', $import->id)->with('status', 'Als Entwurf gespeichert. Bitte die Änderung prüfen und veröffentlichen.');
    }

    public function destroy(Request $request, string $liste, Lieferung $delivery): RedirectResponse
    {
        $this->assertList($liste);
        $key = $request->validate(['schluessel' => ['required', 'string', 'max:200']])['schluessel'];
        abort_if(Paket::entry($liste, $key) === null, 404);
        $import = $delivery->submit(['format_version' => Format::VERSION, 'delete_keys' => [$liste => [$key]]], true, ['source_kind' => 'manual'], $request->user()?->id);

        return redirect()->route('redaktion.import', $import->id)->with('status', 'Zum Löschen vorgemerkt. Der Eintrag bleibt öffentlich, bis Sie die Löschung veröffentlichen.');
    }

    private function assertList(string $list): void
    {
        abort_unless(isset(Format::TYPES[$list]), 404);
    }
}
