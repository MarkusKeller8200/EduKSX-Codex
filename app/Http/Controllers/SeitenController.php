<?php

namespace App\Http\Controllers;

use App\Anzeige\Hierarchien;
use App\Fachlogik\Pruefstand;
use App\Models\Normenhierarchie;
use App\Support\Bereiche;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/** Ansichten der Rechtssammlung. Jede nennt die Bereiche, die sie braucht; die Daten lädt der Browser über /daten. */
class SeitenController extends Controller
{
    public function uebersicht(): Response
    {
        return $this->page('uebersicht');
    }

    public function vergleich(): Response
    {
        return $this->page('vergleich');
    }

    public function herkunft(): Response
    {
        return $this->page('herkunft', ['rechtsgrundlagen']);
    }

    public function rechtsgrundlagen(): Response
    {
        return $this->page('rechtsgrundlagen', ['rechtsgrundlagen', 'texte']);
    }

    public function hierarchie(?string $thema = null, ?string $org = null): Response
    {
        $topics = array_column(Bereiche::get('hierarchien'), 'id');
        abort_if($thema !== null && ! in_array($thema, $topics, true), 404);
        self::publisher($org);

        $thema ??= $topics[0] ?? '';
        $editor = Gate::allows('shared_content.edit');

        return $this->page('hierarchie', ['hierarchien', 'texte'], [
            'thema' => $thema, 'org' => $org,
            'vorschlaege' => $editor ? Hierarchien::suggestions($thema) : [],
            'abgelehnt' => $editor ? Normenhierarchie::query()->where('hierarchy_key', $thema)->first()?->rejected() ?? [] : [],
        ]);
    }

    public function texte(): Response
    {
        return $this->page('texte', ['texte']);
    }

    public function text(string $ls, ?string $nachtrag = null): Response
    {
        $act = Bereiche::get('texte')['erlasse'][$ls] ?? null;
        abort_if($act === null, 404);
        $numbers = array_column($act['fassungen'], 'nachtrag');

        return $this->page('text', ['texte'], ['ls' => $ls, 'nachtrag' => in_array($nachtrag, $numbers, true) ? $nachtrag : end($numbers)]);
    }

    public function aenderungen(?string $org = null, ?string $monate = null): Response
    {
        self::publisher($org === 'alle' ? null : $org);

        return $this->page('aenderungen', ['monitoring'], ['org' => $org === 'alle' ? null : $org, 'monate' => $monate === null ? 24 : (int) $monate, 'pruefung' => Pruefstand::reviews()]);
    }

    /** Mustersystematik und Gegenüberstellung der Sammlungen, die damit arbeiten (CX5, CX8) */
    public function muster(): Response
    {
        return $this->page('muster', ['pflichtkatalog'], ['muster' => Bereiche::get('muster')]);
    }

    public function praxis(?string $org = null): Response
    {
        self::publisher($org);

        return $this->page('praxis', ['praxisthemen', 'hierarchien'], ['org' => $org]);
    }

    public function wegweiser(?string $org = null): Response
    {
        self::publisher($org);

        return $this->page('wegweiser', ['elternwegweiser', 'hierarchien'], ['org' => $org]);
    }

    public function abgleich(): Response
    {
        return $this->page('abgleich', ['rechtsgrundlagen', 'texte']);
    }

    public function gemeinden(): Response
    {
        return $this->page('gemeinden');
    }

    public function bezirk(string $bezirk): Response
    {
        abort_unless(in_array($bezirk, Bereiche::get('bezirke'), true), 404);

        return $this->page('bezirk', ['schulstandorte'], ['bezirk' => $bezirk]);
    }

    public function gemeinde(string $bezirk, string $name): Response
    {
        abort_unless(array_any(Bereiche::get('gemeinden'), fn (array $g): bool => $g['bezirk'] === $bezirk && $g['gemeinde'] === $name), 404);

        return $this->page('gemeinde', ['schulstandorte'], ['bezirk' => $bezirk, 'name' => $name]);
    }

    public function schulgemeinden(): Response
    {
        return $this->page('schulgemeinden', ['schulstandorte']);
    }

    public function schulgemeinde(string $name): Response|RedirectResponse
    {
        $community = array_find(Bereiche::get('schulgemeinden'), fn (array $s): bool => $s['name'] === $name);
        abort_if($community === null, 404);

        // Ohne erfasste Sammlung fehlt der Schlüssel «org» (leere Werte liefert der Bereich nicht mit)
        $org = $community['org'] ?? null;

        return $org !== null ? redirect("/org/{$org}") : $this->page('schulgemeinde', ['schulstandorte'], ['name' => $name]);
    }

    public function organisation(string $org, ?string $pfad = null): Response
    {
        $publisher = self::publisher($org);
        if ($pfad === null) {
            return $this->page('organisation', ['monitoring', 'pflichtkatalog'], ['org' => $org]);
        }
        if (in_array($pfad, ['ansicht-nachbau', 'ansicht-iframe', 'ansicht-vergleich', 'ansicht-matrix'], true)) {
            return $this->page('ansicht', $pfad === 'ansicht-matrix' ? ['matrix', 'pflichtkatalog'] : [], ['org' => $org, 'art' => $pfad]);
        }
        $children = $publisher['sections'] ?? [];
        foreach (explode('-', $pfad) as $index) {
            abort_unless(ctype_digit($index) && isset($children[(int) $index]), 404);
            $children = $children[(int) $index]['kinder'];
        }

        return $this->page('rubrik', ['pflichtkatalog'], ['org' => $org, 'pfad' => array_map(intval(...), explode('-', $pfad))]);
    }

    public function standorte(?string $filter = null): Response
    {
        return $this->page('standorte', ['schulstandorte'], ['filter' => $filter]);
    }

    public function schultraeger(?string $auswahl = null, ?string $stufe = null): Response
    {
        return $this->page('schultraeger', ['schulstandorte'], ['auswahl' => array_values(array_filter(explode(',', (string) $auswahl), fn (string $code): bool => ! in_array($code, ['', 'keine'], true))), 'stufe' => $stufe === 'S' ? 'S' : 'P']);
    }

    public function matrix(?string $auswahl = null): Response
    {
        return $this->page('matrix', ['matrix', 'pflichtkatalog'], ['auswahl' => array_slice(array_values(array_filter(explode(',', (string) $auswahl), fn (string $id): bool => $id !== '')), 0, 3)]);
    }

    public function pflicht(?string $org = null): Response
    {
        self::publisher($org);

        return $this->page('pflicht', ['matrix', 'pflichtkatalog', 'texte'], ['org' => $org, 'notizen' => (object) ($org === null ? [] : Pruefstand::notes($org))]);
    }

    public function grundlagen(): Response
    {
        return $this->page('grundlagen');
    }

    /** @return array<string, mixed>|null */
    private static function publisher(?string $id): ?array
    {
        if ($id === null) {
            return null;
        }
        $publisher = array_find(Bereiche::get('organisationen'), fn (array $o): bool => $o['id'] === $id);
        abort_if($publisher === null, 404);

        return $publisher;
    }
}
