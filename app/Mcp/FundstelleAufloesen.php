<?php

namespace App\Mcp;

use App\Http\Controllers\Api\ErlassController;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;

/** Fundstelle → Wortlaut am Stichtag */
#[Name('codex_resolve_citation')]
#[Title('Fundstelle nachschlagen')]
#[Description('Liefert zu einer Fundstelle wie «LS 412.100 § 28» oder «SR 210 Art. 301» den Erlass, die am Stichtag geltende Fassung, den Wortlaut des Artikels und den Link zum Zitieren.')]
final class FundstelleAufloesen extends Werkzeug
{
    public function handle(Request $request, ErlassController $api): ResponseFactory|Response
    {
        $data = $request->validate([
            'citation' => ['required', 'string', 'max:100'],
            'valid_on' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return $this->answer($api->citation(...), $data);
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'citation' => $schema->string()->required()->description('LS (Kanton Zürich) oder SR (Bund) mit Nummer, dazu § oder Art.'),
            'valid_on' => $schema->string()->description('Stichtag JJJJ-MM-TT; ohne Angabe gilt heute'),
        ];
    }
}
