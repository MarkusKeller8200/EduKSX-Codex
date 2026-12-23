<?php

namespace App\Http\Controllers\Redaktion;

use App\Bestand\Felder;
use App\Http\Controllers\Controller;
use App\Models\Matrixzelle;
use App\Support\Bereiche;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use stdClass;

/**
 * Zelle der Struktur-Matrix und des Pflichtkatalogs von Hand zuordnen (CDX-F-12, #43). Zeilen des Pflichtkatalogs werden
 * sonst laufend über Suchmuster berechnet; ohne eigene Zuordnung gilt wieder das Suchmuster.
 */
final class MatrixController extends Controller
{
    use GehoertZurSammlung;

    public function show(string $org, string $zeile): JsonResponse
    {
        $publisher = $this->publisher($org);
        $row = self::row($zeile);
        $cell = Bereiche::get('matrix')['zellen'][$zeile][$org] ?? null;
        $shown = array_map(fn (array $d): array => [$d['titel'], $d['url']], $cell['docs'] ?? []);
        $chosen = array_column(array_filter(Bereiche::get('dokumente'), fn (array $d): bool => $d['org'] === $org && in_array([$d['titel'], $d['url']], $shown, true)), 'vid');

        return response()->json([
            'dokument' => $row->document, 'status' => $cell['status'] ?? 'nein', 'hand' => $cell['hand'] ?? false, 'katalog' => $row->mandatory_document_id !== null,
            'dokumente' => DB::table('legal_acts')->where('publisher_id', $publisher->id)->whereNull('deleted_at')->orderBy('title')->get(['act_key', 'title'])
                ->map(fn (stdClass $a): array => ['id' => $a->act_key, 'titel' => $a->title, 'gewaehlt' => in_array($a->act_key, $chosen, true)])->all(),
        ]);
    }

    public function update(Request $request, string $org, string $zeile): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $row = self::row($zeile);
        $data = $request->validate([
            'status' => ['required', Rule::in(['ja', 'unsicher', 'nein'])],
            'dokumente' => ['array', 'max:100', 'required_unless:status,nein'], 'dokumente.*' => ['string', Rule::exists('legal_acts', 'act_key')->where('publisher_id', $publisher->id)->whereNull('deleted_at')],
        ], ['dokumente.*' => 'Bitte mindestens ein Dokument dieser Sammlung wählen.']);
        $acts = $data['status'] === 'nein' ? [] : DB::table('legal_acts')->whereIn('act_key', $data['dokumente'])->orderBy('title')->pluck('id')->all();
        DB::transaction(function () use ($row, $publisher, $data, $acts): void {
            if ($row->id === null) {
                $row->id = (string) Str::uuid7();
                DB::table('matrix_rows')->insert(['id' => $row->id, 'row_key' => $row->row_key, 'menu' => 'Pflichtkatalog Schulgemeinde', 'document' => $row->document, 'is_mandatory' => true, 'mandatory_document_id' => $row->mandatory_document_id]);
            }
            $cell = Matrixzelle::updateOrCreate(['matrix_row_id' => $row->id, 'publisher_id' => $publisher->id], ['status' => Felder::LISTEN['zelle'][$data['status']], 'assignment' => 'manual', 'notes' => '{}']);
            DB::table('matrix_cell_acts')->where('matrix_cell_id', $cell->id)->delete();
            DB::table('matrix_cell_acts')->insert(array_map(fn (string $act, int $n): array => ['matrix_cell_id' => $cell->id, 'legal_act_id' => $act, 'position' => $n], $acts, array_keys($acts)));
        });
        Bereiche::flush();

        return back()->with('status', "«{$row->document}» ist zugeordnet.");
    }

    /** Zurück zur Zuordnung über Suchmuster */
    public function destroy(string $org, string $zeile): RedirectResponse
    {
        $publisher = $this->publisher($org);
        $row = self::row($zeile);
        abort_if($row->mandatory_document_id === null || $row->id === null, 404);
        Matrixzelle::query()->where('matrix_row_id', $row->id)->where('publisher_id', $publisher->id)->firstOrFail()->delete();

        return back()->with('status', "«{$row->document}» wird wieder automatisch zugeordnet.");
    }

    /** Feste Zeile oder Eintrag des Pflichtkatalogs; dessen Zeile entsteht erst mit der ersten Zuordnung von Hand (id = null). */
    private static function row(string $key): stdClass
    {
        $row = DB::table('matrix_rows')->where('row_key', $key)->first(['id', 'row_key', 'document', 'mandatory_document_id']);
        if ($row !== null) {
            return $row;
        }
        $entry = DB::table('mandatory_documents')->where('document_key', $key)->whereNull('deleted_at')->first(['id', 'document']) ?? abort(404);

        return (object) ['id' => null, 'row_key' => $key, 'document' => $entry->document, 'mandatory_document_id' => $entry->id];
    }
}
