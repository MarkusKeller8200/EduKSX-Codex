<?php

namespace App\Http\Controllers\Redaktion;

use App\Http\Controllers\Controller;
use App\Sammlung\Erlasse;
use App\Sammlung\Original;
use App\Sammlung\PdfText;
use App\Sammlung\Texterkennung;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Text einer Fassung: aus dem PDF erstellen, neben dem PDF prüfen, freigeben (#35, CX9–CX11). */
final class TextController extends Controller
{
    use GehoertZurSammlung;

    /** So lange wartet die Redaktion höchstens auf die Texterkennung; grosse Scans liest `codex:texte` */
    private const SECONDS = 90;

    public function __construct(private readonly Erlasse $acts) {}

    public function show(string $org, string $id, string $version): Response
    {
        $row = $this->findVersion($org, $id, $version);
        $act = $row->act()->firstOrFail();
        $draft = $row->getAttribute('text_draft');

        return Inertia::render('redaktion/text', [
            'sammlung' => $org,
            'erlass' => ['id' => $act->id, 'title' => $act->title, 'act_key' => $act->act_key],
            'fassung' => ['id' => $row->id, 'label' => $row->label, 'status' => $row->status],
            'text' => (string) ($draft ?? $row->getAttribute('text_markdown')),
            'stand' => match (true) {
                $draft !== null => 'entwurf', $row->getAttribute('text_markdown') === null => 'ohne', $row->getAttribute('text_origin') === 'generated' => 'erstellt', default => 'geliefert'
            },
            'rahmen' => route('vorschau', ['dokument' => $act->act_key, 'fassung' => $row->id], false),
            'original' => $row->file_url,
            'texterkennung' => Texterkennung::available(),
        ]);
    }

    /** Vorschlag aus dem PDF; ein schon freigegebener Text bleibt bis zur neuen Freigabe stehen. */
    public function extract(Request $request, string $org, string $id, string $version): RedirectResponse
    {
        $row = $this->findVersion($org, $id, $version);
        if (! PdfText::available()) {
            throw ValidationException::withMessages(['text' => 'Auf diesem Server fehlt das Programm zum Auslesen von PDF (poppler).']);
        }
        $pdf = Original::read($row->storage_reference, $row->file_url);
        if ($pdf === null) {
            throw ValidationException::withMessages(['text' => 'Das PDF ist gerade nicht erreichbar. Bitte später nochmals versuchen oder das PDF als neue Fassung hochladen.']);
        }
        $always = $request->boolean('texterkennung');
        $result = PdfText::extractOrRecognize($pdf, self::SECONDS, $always);
        if ($always && $result !== null && ! $result['erkannt']) {
            throw ValidationException::withMessages(['text' => 'Die Texterkennung hat nichts Brauchbares gefunden oder zu lange gebraucht. Der bisherige Text bleibt.']);
        }
        if ($result === null || $result['markdown'] === '' || $result['scan']) {
            throw ValidationException::withMessages(['text' => $result === null
                ? 'Der Text liess sich nicht auslesen, vermutlich ist das PDF geschützt oder beschädigt.'
                : 'Das PDF ist vermutlich ein Scan, und die Texterkennung hat nichts Brauchbares gefunden oder zu lange gebraucht. Bitte das ursprüngliche PDF aus der Textverarbeitung hochladen oder den Text von Hand erfassen.']);
        }
        $row->update(['text_draft' => $result['markdown'], 'page_count' => $result['seiten']]);

        return redirect()->route('redaktion.text', [$org, $id, $version])->with('status', $result['erkannt']
            ? ($always ? '' : 'Das PDF ist ein Scan. ').'Der Text stammt aus der Texterkennung. Bitte Wort für Wort mit dem PDF vergleichen, vor allem Zahlen, Daten und Paragrafen.'
            : 'Der Text ist ausgelesen. Bitte mit dem PDF vergleichen und dann freigeben.');
    }

    public function save(Request $request, string $org, string $id, string $version): RedirectResponse
    {
        $row = $this->findVersion($org, $id, $version);
        $data = $request->validate(['text' => ['required', 'string', 'max:3000000'], 'freigeben' => ['boolean']]);
        $text = trim(str_replace(["\r\n", "\0"], ["\n", ''], $data['text']));
        if (! $request->boolean('freigeben')) {
            $row->update(['text_draft' => $text]);

            return back()->with('status', 'Der Entwurf des Textes ist gespeichert.');
        }
        // Von der Gemeinde gelieferter Text bleibt auch nach einer Korrektur ihr Text
        $generated = $row->getAttribute('text_draft') !== null || $row->getAttribute('text_origin') !== 'publisher';
        $this->acts->approveText($row, $text, $generated, $request->user()?->id);

        return redirect()->route('redaktion.sammlung', $org)->with('status', "Der Text zu «{$row->label}» ist freigegeben.");
    }

    /** Entwurf verwerfen; ohne Entwurf den freigegebenen Text zurückziehen. */
    public function destroy(string $org, string $id, string $version): RedirectResponse
    {
        $row = $this->findVersion($org, $id, $version);
        if ($row->getAttribute('text_draft') !== null) {
            $row->update(['text_draft' => null]);

            return redirect()->route('redaktion.sammlung', $org)->with('status', 'Der Entwurf des Textes ist verworfen.');
        }
        $this->acts->removeText($row);

        return redirect()->route('redaktion.sammlung', $org)->with('status', 'Der Text ist nicht mehr öffentlich.');
    }
}
