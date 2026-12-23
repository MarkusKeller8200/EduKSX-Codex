<?php

namespace App\Mcp;

use App\Http\Controllers\Api\ErlassController;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request as HttpRequest;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

/** Fassungen eines Erlasses */
#[Name('codex_list_versions')]
#[Title('Fassungen eines Erlasses')]
#[Description('Nennt alle bekannten Fassungen eines Erlasses mit Gültigkeit und Kennung.')]
final class FassungenAuflisten extends Werkzeug
{
    public function handle(Request $request, ErlassController $api): ResponseFactory|Response
    {
        $data = $request->validate([
            'legal_act_id' => ['required', 'uuid'],
            'valid_on' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return $this->answer(fn (HttpRequest $r) => $api->versions($r, $data['legal_act_id']), ['valid_on' => $data['valid_on'] ?? null]);
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'legal_act_id' => $schema->string()->required()->description('Kennung aus Suche oder Fundstelle'),
            'valid_on' => $schema->string()->description('Nur Fassungen, die an diesem Tag gelten (JJJJ-MM-TT)'),
        ];
    }
}
