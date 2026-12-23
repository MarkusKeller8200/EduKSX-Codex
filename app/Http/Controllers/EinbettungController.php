<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ContentSecurityPolicy;
use App\Schnittstelle\Einbettung;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Baustein und iFrame für die Websites der Gemeinden (CX3). */
final class EinbettungController
{
    /** Der Baustein <eduksx-codex>; Version 1 bleibt für eingebaute Websites verträglich. */
    public function component(Request $request): Response
    {
        $css = (string) file_get_contents(resource_path('embed/codex-v1.css'));
        $js = (string) file_get_contents(resource_path('embed/codex-v1.js'));

        return self::script($request, str_replace("'/*CSS*/'", (string) json_encode($css, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $js));
    }

    public function frameScript(Request $request): Response
    {
        return self::script($request, (string) file_get_contents(resource_path('embed/rahmen.js')));
    }

    public function show(Request $request, string $org): Response
    {
        $data = Einbettung::of($org);
        abort_if($data === null, 404);
        $given = array_filter($request->only(['farbe', 'text', 'schrift']), fn (mixed $v): bool => is_string($v) && $v !== '' && strlen($v) < 100);

        return response()->view('einbettung', ['schluessel' => $org, 'name' => $data['name'], 'angaben' => $given], 200, [ContentSecurityPolicy::EMBEDDABLE => '1']);
    }

    private static function script(Request $request, string $js): Response
    {
        $etag = '"'.hash('xxh128', $js).'"';
        $headers = ['Content-Type' => 'text/javascript; charset=utf-8', 'ETag' => $etag, 'Cache-Control' => 'public, max-age=3600', 'Cross-Origin-Resource-Policy' => 'cross-origin'];

        return $request->headers->get('If-None-Match') === $etag ? new Response('', 304, $headers) : new Response($js, 200, $headers);
    }
}
