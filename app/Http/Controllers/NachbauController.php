<?php

namespace App\Http\Controllers;

use App\Support\Bereiche;
use Illuminate\Contracts\View\View;

/** Nachbau der Gemeinde-Website mit den erfassten Daten; als iFrame-Variante mit eingebetteter Rechtssammlung. */
class NachbauController extends Controller
{
    /** Vorlagen mit gemeinsamem Rahmen (components/nachbau/geruest) */
    private const WITH_FRAME = ['iweb_gk', 'dam', 'contao', 'escola_tables'];

    private const OWN_FRAME = ['iweb', 'escola_tree', 'wp', 'escola_tables_sb'];

    private const THEME = ['font' => 'Arial', 'text' => '#1d1d1d', 'primary' => '#2f5bd3', 'button' => '#2f5bd3', 'surface' => '#f4f4f4', 'dark' => '#333333'];

    public function show(string $org): View
    {
        return $this->view($org, false);
    }

    public function iframe(string $org): View
    {
        return $this->view($org, true);
    }

    private function view(string $org, bool $iframe): View
    {
        $publisher = array_find(Bereiche::get('organisationen'), fn (array $o): bool => $o['id'] === $org);
        abort_if($publisher === null, 404);
        $template = in_array($publisher['renderer'] ?? null, [...self::WITH_FRAME, ...self::OWN_FRAME], true) ? $publisher['renderer'] : 'escola_tables';
        $publisher['menu_pfad'] = ($publisher['menu_pfad'] ?? []) ?: ['Rechtssammlung'];

        return view('nachbau.seite', [
            'o' => $publisher, 'art' => $template, 'iframe' => $iframe, 'geruest' => in_array($template, self::WITH_FRAME, true),
            't' => self::theme($publisher['theme'] ?? []), 'adresse' => preg_replace('#^(?:https?://)?(?:www\.)?([^/?\#]+).*$#', '$1 › …', (string) $publisher['rs_url']),
            'anzahl' => self::count(...),
            'dateityp' => fn (array $d): string => strtolower(pathinfo((string) parse_url((string) ($d['url'] ?? ''), PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'pdf',
        ]);
    }

    /**
     * Farben und Schrift der Website. Sie stehen im Stylesheet, darum nur die Zeichen von Farb- und Schriftangaben.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, string>
     */
    private static function theme(array $theme): array
    {
        $clean = array_filter(array_map(fn (mixed $v): string => is_string($v) && preg_match('/^[\w #(),.%-]{1,60}$/', $v) === 1 ? $v : '', $theme));

        return [...self::THEME, 'heading' => $clean['font'] ?? self::THEME['font'], ...$clean];
    }

    /** @param  array<string, mixed>  $node */
    private static function count(array $node): int
    {
        return count($node['dokumente']) + array_sum(array_map(self::count(...), $node['kinder']));
    }
}
