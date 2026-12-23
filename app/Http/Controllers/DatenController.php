<?php

namespace App\Http\Controllers;

use App\Bestand\Felder;
use App\Support\Bereiche;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Daten der Oberfläche je Bereich. Die Adresse trägt den Stand der Inhalte (?v=…), darum darf der Browser sie
 * dauerhaft behalten; mit jeder Änderung an den Inhalten ändert sich der Stand. Für Dritte gilt /api/v1.
 */
class DatenController extends Controller
{
    /** @var list<string> */
    public const SLICES = ['grund', 'gemeinden', 'schulgemeinden', 'organisationen', 'schulstandorte', 'rechtsgrundlagen', 'pflichtkatalog', 'matrix', 'elternwegweiser', 'praxisthemen', 'texte', 'hierarchien', 'monitoring'];

    public function slice(Request $request, string $bereich): JsonResponse
    {
        abort_unless(in_array($bereich, self::SLICES, true), 404);

        return $this->json($request, Bereiche::get($bereich));
    }

    /** Text einer Fassung mit den Änderungen gegenüber der vorherigen. */
    public function text(Request $request, string $ls, string $nachtrag): JsonResponse
    {
        $version = self::version($ls, $nachtrag);
        $difference = DB::table('act_version_differences')->where('new_version_id', $version->id)->first(['changes', 'summary']);

        return $this->json($request, [
            'text' => $version->text_markdown,
            'delta' => $difference === null ? null : ['aenderungen' => Felder::json($difference->changes), 'zusammenfassung' => Felder::json($difference->summary)],
        ]);
    }

    public function markdown(string $ls, string $nachtrag): Response
    {
        return response((string) self::version($ls, $nachtrag)->text_markdown, 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.preg_replace('/[^\w.-]+/', '-', "{$ls}_{$nachtrag}").'.md"',
        ]);
    }

    private static function version(string $act, string $number): stdClass
    {
        $row = DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->where('supplement_number', $number)->whereNotNull('text_markdown')
            ->where('act_versions.status', '<>', 'draft')->whereNull('legal_acts.deleted_at')->whereIn('citation', ["LS {$act}", 'SR '.preg_replace('/^sr-/', '', $act)])
            ->first(['act_versions.id', 'text_markdown']);
        abort_if($row === null, 404);

        return $row;
    }

    /** @param  array<array-key, mixed>  $data */
    private function json(Request $request, array $data): JsonResponse
    {
        $response = response()->json($data, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $current = $request->query('v') === Bereiche::revision();
        $response->headers->set('Cache-Control', $current ? 'public, max-age=86400, immutable' : 'no-cache');

        return $response;
    }
}
