<?php

namespace App\Mcp;

use App\Http\Controllers\Api\RessourcenController;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

/** Herausgeber mit Kennung */
#[Name('codex_list_publishers')]
#[Title('Herausgeber auflisten')]
#[Description('Nennt Bund, Kanton und Gemeinden mit einer Rechtssammlung im Codex samt Kennung für die Suche.')]
final class HerausgeberAuflisten extends Werkzeug
{
    public function handle(Request $request, RessourcenController $api): ResponseFactory|Response
    {
        $data = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        return $this->answer($api->index(...), ['limit' => $data['limit'] ?? 200], fn (array $content): array => [
            ...$content, 'data' => array_map(fn (array $p): array => array_intersect_key($p, array_flip(['id', 'publisher_key', 'name', 'level', 'publisher_type', 'district', 'seat', 'legal_collection_url'])), $content['data']),
        ], 'publishers');
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()->min(1)->max(200)->description('Höchstens so viele (Vorgabe 200)'),
        ];
    }
}
