<?php

namespace App\Mcp;

use App\Fachlogik\Textstelle;
use App\Http\Controllers\Api\ErlassController;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request as HttpRequest;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

/** Verzeichnis der Stellen oder Wortlaut einer Stelle; nie der ganze Erlass auf einmal */
#[Name('codex_get_text')]
#[Title('Text einer Fassung lesen')]
#[Description('Ohne «location» das Verzeichnis der Stellen (z. B. «§ 28.»), mit «location» der Wortlaut dieser Stelle. Bei Gemeinden ist das PDF massgebend, der Text ist daraus ausgelesen.')]
final class TextLesen extends Werkzeug
{
    public function handle(Request $request, ErlassController $api): ResponseFactory|Response
    {
        $data = $request->validate([
            'act_version_id' => ['required', 'uuid'],
            'location' => ['nullable', 'string', 'max:60'],
        ]);

        return $this->answer(fn (HttpRequest $r) => $api->text($r, $data['act_version_id']), [], function (array $content) use ($data): array {
            $text = $content['data']['text_markdown'];
            unset($content['data']['text_markdown']);
            if (! isset($data['location'])) {
                return $content;
            }
            unset($content['data']['outline']);

            return ['data' => [...$content['data'], 'location' => $data['location'], 'text' => Textstelle::text($text, $data['location'])]];
        });
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'act_version_id' => $schema->string()->required()->description('Kennung der Fassung aus codex_list_versions'),
            'location' => $schema->string()->description('Stelle genau wie im Verzeichnis'),
        ];
    }
}
