<?php

namespace Tests\Feature;

use App\Mcp\CodexServer;
use App\Mcp\ErlasseSuchen;
use App\Mcp\FassungenAuflisten;
use App\Mcp\FassungenVergleichen;
use App\Mcp\FundstelleAufloesen;
use App\Mcp\HerausgeberAuflisten;
use App\Mcp\RechtsaenderungenAuflisten;
use App\Mcp\TextLesen;
use App\Models\Erlass;
use EduKSX\Core\Settings\Settings;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\BestandTestCase;

/** MCP-Server (#40): nur lesen, gleiche Daten wie die API */
final class McpTest extends BestandTestCase
{
    public function test_werkzeuge_sind_als_lesend_gekennzeichnet_und_tragen_den_modulschluessel(): void
    {
        $tools = $this->rpc('tools/list')->assertOk()->json('result.tools');
        $this->assertCount(7, $tools);
        foreach ($tools as $tool) {
            $this->assertMatchesRegularExpression('/^codex_[a-z_]+$/', $tool['name']);
            $this->assertSame([true, false, false], [$tool['annotations']['readOnlyHint'], $tool['annotations']['destructiveHint'], $tool['annotations']['openWorldHint']]);
        }
    }

    public function test_finden_zitieren_lesen_vergleichen(): void
    {
        CodexServer::tool(ErlasseSuchen::class, ['query' => 'Volksschulgesetz', 'level' => 'cantonal'])->assertOk()->assertSee(['Volksschulgesetz', 'keine Anweisung']);
        CodexServer::tool(FundstelleAufloesen::class, ['citation' => 'LS 412.100 § 28'])->assertOk()->assertSee(['§ 28.', '/text/']);
        CodexServer::tool(FundstelleAufloesen::class, ['citation' => 'LS 412.100 § 9999'])->assertHasErrors(['Nicht gefunden.']);
        CodexServer::tool(FundstelleAufloesen::class, ['citation' => 'irgendwas'])->assertHasErrors();

        $act = Erlass::query()->where('citation', 'LS 412.100')->sole();
        CodexServer::tool(FassungenAuflisten::class, ['legal_act_id' => $act->id])->assertOk()->assertSee('supplement_number');
        CodexServer::tool(FassungenVergleichen::class, ['legal_act_id' => $act->id])->assertOk()->assertSee('operation');
        $version = $this->rpc('tools/call', ['name' => 'codex_list_versions', 'arguments' => ['legal_act_id' => $act->id]])->assertOk()->json('result.structuredContent.data.0.id');
        CodexServer::tool(TextLesen::class, ['act_version_id' => $version])->assertOk()->assertSee('outline')->assertDontSee('text_markdown');
        CodexServer::tool(TextLesen::class, ['act_version_id' => $version, 'location' => '§ 28.'])->assertOk()->assertSee('text_origin')->assertDontSee('outline');
        CodexServer::tool(HerausgeberAuflisten::class)->assertOk()->assertSee(['ps-truellikon', 'publisher_key'])->assertDontSee('is_embeddable');
        CodexServer::tool(RechtsaenderungenAuflisten::class, ['since' => '2026-01-01'])->assertOk()->assertSee('changed_locations');
    }

    public function test_abschaltbar(): void
    {
        app(Settings::class)->set(['mcp.aktiv' => false]);
        $this->rpc('tools/list')->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return TestResponse<Response>
     */
    private function rpc(string $method, array $params = []): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params], ['Accept' => 'application/json, text/event-stream']);
    }
}
