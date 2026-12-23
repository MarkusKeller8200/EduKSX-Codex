<?php

namespace App\Mcp;

use App\Http\Controllers\Api\SammlungController;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

/** Rechtsänderungen und betroffene Organisationen */
#[Name('codex_list_legal_changes')]
#[Title('Rechtsänderungen auflisten')]
#[Description('Nennt Änderungen im Recht von Bund und Kanton mit den geänderten Stellen und den Herausgebern, deren Dokumente sich darauf stützen.')]
final class RechtsaenderungenAuflisten extends Werkzeug
{
    public function handle(Request $request, SammlungController $api): ResponseFactory|Response
    {
        return $this->answer($api->legalChanges(...), $request->validate(['since' => ['nullable', 'date_format:Y-m-d'], 'publisher_id' => ['nullable', 'uuid']]));
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'since' => $schema->string()->description('Nur Änderungen ab diesem Tag (JJJJ-MM-TT); empfohlen, sonst wird die Antwort lang'),
            'publisher_id' => $schema->string()->description('Nur Änderungen, die diesen Herausgeber betreffen'),
        ];
    }
}
