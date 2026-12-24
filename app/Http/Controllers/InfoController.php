<?php

namespace App\Http\Controllers;

use App\Support\AppVersion;
use App\Support\Datenmodell;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Response;

/** Seiten der Fusszeile (W1–W13 der Modulvorlage) und die Unterlagen für Entwickler. */
class InfoController extends Controller
{
    public function hilfe(): Response
    {
        return $this->text('hilfe', 'Hilfe');
    }

    public function kiHinweise(): Response
    {
        return $this->text('ki-hinweise', 'Hinweise zu KI');
    }

    public function rechtliches(): Response
    {
        return $this->text('rechtliches', 'Rechtliches und Lizenzen');
    }

    public function datenschutz(): Response
    {
        return $this->text('datenschutz', 'Datenschutz');
    }

    public function impressum(): Response
    {
        return $this->page('info/impressum', [], ['impressum' => config('codex.imprint')]);
    }

    public function versionen(): Response
    {
        return $this->page('info/versionen', [], ['versionen' => AppVersion::changelog()]);
    }

    /** Laufende Version; offene Seiten fragen sie ab und weisen auf eine neue hin (KONZEPT-DESIGN DS30). */
    public function version(): JsonResponse
    {
        $info = AppVersion::info();

        return response()->json(['version' => $info['version'], 'stage' => $info['stufe'], 'build' => $info['build']])
            ->header('Cache-Control', 'no-store');
    }

    public function sitemap(): Response
    {
        return $this->page('info/sitemap');
    }

    public function entwickler(): Response
    {
        return $this->page('info/entwickler', [], ['tabellen' => Datenmodell::tables(), 'adresse' => rtrim((string) config('app.url'), '/')]);
    }

    public function schema(): HttpResponse
    {
        return response((string) file_get_contents(database_path('schema/codex.sql')), 200, [
            'Content-Type' => 'application/sql; charset=utf-8', 'Content-Disposition' => 'attachment; filename="codex-datenmodell.sql"',
        ]);
    }

    private function text(string $file, string $title): Response
    {
        $html = Str::markdown((string) file_get_contents(resource_path("inhalt/{$file}.md")), ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return $this->page('info/text', [], ['titel' => $title, 'html' => $html]);
    }
}
