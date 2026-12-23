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

/** Suche in Erlassen und kommunalen Dokumenten */
#[Name('codex_search_legal_acts')]
#[Title('Erlasse suchen')]
#[Description('Sucht in Titeln und Texten von Bundesrecht, kantonalem Recht (Zürich) und Dokumenten der Gemeinden. Liefert je Treffer Titel, Herausgeber, Fassung, Fundstelle im Text, Auszug und Link. Alle Wörter müssen vorkommen.')]
final class ErlasseSuchen extends Werkzeug
{
    public function handle(Request $request, ErlassController $api): ResponseFactory|Response
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:200'],
            'level' => ['nullable', 'in:federal,cantonal,municipal'],
            'publisher_id' => ['nullable', 'uuid'],
            'valid_on' => ['nullable', 'date_format:Y-m-d'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return $this->answer($api->search(...), ['q' => $data['query'], 'limit' => $data['limit'] ?? 10, ...array_diff_key($data, ['query' => 1, 'limit' => 1])]);
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->required()->description('Suchwörter, z. B. «Absenzen» oder «Schulpflege Organisation»'),
            'level' => $schema->string()->enum(['federal', 'cantonal', 'municipal'])->description('Nur Bund, Kanton oder Gemeinden'),
            'publisher_id' => $schema->string()->description('Nur dieser Herausgeber, Kennung aus codex_list_publishers'),
            'valid_on' => $schema->string()->description('Stichtag JJJJ-MM-TT; ohne Angabe gilt heute'),
            'limit' => $schema->integer()->min(1)->max(50)->description('Höchstens so viele Treffer (Vorgabe 10)'),
        ];
    }
}
