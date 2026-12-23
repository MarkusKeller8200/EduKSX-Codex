<?php

namespace App\Http\Controllers\Api;

use App\Schnittstelle\Beschreibung;
use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class OpenApiController
{
    /** OpenAPI-Beschreibung mit der Adresse und Version dieser Instanz. */
    public function __invoke(Request $request): JsonResponse|Response
    {
        $spec = Beschreibung::spec();
        $spec['servers'] = [['url' => url('/'), 'description' => (string) config('app.name')]];
        $spec['info']['version'] = (string) config('codex.version');

        return ETag::publicJson($request, $spec, 300);
    }
}
