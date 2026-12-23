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

/** Unterschied zweier Fassungen */
#[Name('codex_compare_versions')]
#[Title('Zwei Fassungen vergleichen')]
#[Description('Zeigt neue, gestrichene und geänderte Absätze zwischen zwei Fassungen eines Erlasses. Ohne Angabe werden die zwei jüngsten verglichen.')]
final class FassungenVergleichen extends Werkzeug
{
    public function handle(Request $request, ErlassController $api): ResponseFactory|Response
    {
        $data = $request->validate([
            'legal_act_id' => ['required', 'uuid'],
            'old_version_id' => ['nullable', 'uuid'],
            'new_version_id' => ['nullable', 'uuid'],
        ]);

        return $this->answer(fn (HttpRequest $r) => $api->differences($r, $data['legal_act_id']), array_diff_key($data, ['legal_act_id' => 1]));
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'legal_act_id' => $schema->string()->required()->description('Kennung aus Suche oder Fundstelle'),
            'old_version_id' => $schema->string()->description('Ältere Fassung, optional'),
            'new_version_id' => $schema->string()->description('Neuere Fassung, optional'),
        ];
    }
}
