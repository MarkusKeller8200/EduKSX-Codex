<?php

namespace App\Http\Controllers\Redaktion;

use App\Http\Controllers\Controller;
use App\Models\Normenhierarchie;
use App\Pflege\Format;
use App\Pflege\Lieferung;
use App\Pflege\Paket;
use App\Support\Bereiche;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Maschinell erkannte Verbindungen einer Normenhierarchie (CDX-F-10): übernehmen als Entwurf mit der üblichen Freigabe,
 * ablehnen oder Abgelehntes zurückholen. Abgelehnte Paare stehen mit Status `rejected` in `hierarchy_edges`.
 */
final class VorschlagController extends Controller
{
    public function __invoke(Request $request, string $thema, Lieferung $delivery): RedirectResponse
    {
        $model = Normenhierarchie::query()->where('hierarchy_key', $thema)->whereNull('deleted_at')->firstOrFail();
        $data = $request->validate(['entscheid' => ['required', Rule::in(['uebernehmen', 'ablehnen', 'zurueckholen'])], 'paare' => ['required', 'array', 'min:1', 'max:200'], 'paare.*' => ['required', 'string', 'max:300']],
            ['paare.*' => 'Bitte mindestens einen Vorschlag wählen.']);
        /** @var list<string> $pairs «von>nach» */
        $pairs = array_values(array_unique($data['paare']));

        if ($data['entscheid'] === 'zurueckholen') {
            $nodes = $model->nodeKeys();
            foreach ($pairs as $pair) {
                [$from, $to] = [...explode('>', $pair, 2), ''];
                DB::table('hierarchy_edges')->where('norm_hierarchy_id', $model->id)->where('status', 'rejected')->where('from_node_id', $nodes[$from] ?? null)->where('to_node_id', $nodes[$to] ?? null)->delete();
            }
            Bereiche::flush();

            return back()->with('status', 'Die Vorschläge sind wieder da.');
        }

        $open = collect(Bereiche::get('hierarchien'))->firstWhere('id', $thema)['vorschlaege'] ?? [];
        $chosen = array_values(array_filter($open, fn (array $s): bool => in_array("{$s['von']}>{$s['nach']}", $pairs, true)));
        if (count($chosen) !== count($pairs)) {
            throw ValidationException::withMessages(['paare' => 'Die Vorschläge haben sich geändert. Bitte die Seite neu laden.']);
        }

        return $data['entscheid'] === 'ablehnen' ? $this->reject($request, $model, $chosen) : $this->accept($request, $thema, $chosen, $delivery);
    }

    /** @param  list<array<string, mixed>>  $chosen */
    private function reject(Request $request, Normenhierarchie $model, array $chosen): RedirectResponse
    {
        $nodes = $model->nodeKeys();
        DB::table('hierarchy_edges')->insertOrIgnore(array_map(fn (array $s): array => [
            'id' => (string) Str::uuid7(), 'norm_hierarchy_id' => $model->id, 'from_node_id' => $nodes[$s['von']], 'to_node_id' => $nodes[$s['nach']], 'relation' => $s['art'], 'relation_type' => 'suggestion',
            'reference_count' => $s['verweise'], 'status' => 'rejected', 'verified_by_id' => $request->user()?->id, 'verified_at' => now(),
        ], $chosen));
        Bereiche::flush();

        return back()->with('status', count($chosen) === 1 ? 'Der Vorschlag ist abgelehnt.' : count($chosen).' Vorschläge sind abgelehnt.');
    }

    /** @param  list<array<string, mixed>>  $chosen */
    private function accept(Request $request, string $key, array $chosen, Lieferung $delivery): RedirectResponse
    {
        $entry = Paket::entry('norm_hierarchies', $key) ?? abort(404);
        $citation = array_column($entry['nodes'], 'citation', 'node_key');
        foreach ($chosen as $s) {
            // Art mit Stelle, z. B. «Grundlage (Ingress)»
            $relation = trim((string) preg_replace('/\s*\(.*$/u', '', $s['art']));
            $type = ['Grundlage' => 'basis', 'Vollzug' => 'implementation'][$relation] ?? 'reference';
            $entry['edges'][] = ['from_node_key' => $s['von'], 'to_node_key' => $s['nach'], 'relation' => $relation, 'relation_type' => $type,
                // «Fussnoten» ist keine Stelle, die sich nachschlagen lässt
                'evidences' => $type === 'reference' ? [] : [['citation' => $citation[$s['von']], 'location' => $s['stelle'], 'side' => 'from']]];
        }
        $import = $delivery->submit(['format_version' => Format::VERSION, 'norm_hierarchies' => [Format::canonical('norm_hierarchies', $entry)]], true,
            ['source_kind' => 'manual', 'research_note' => 'Verbindungen aus den Vorschlägen der maschinellen Auswertung'], $request->user()?->id);

        return redirect()->route('redaktion.import', $import->id)->with('status', 'Als Entwurf gespeichert. Bitte die Änderung prüfen und veröffentlichen.');
    }
}
