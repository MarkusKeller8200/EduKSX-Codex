<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\BestandTestCase;

final class EinbettungTest extends BestandTestCase
{
    public function test_baustein_ist_von_fremden_websites_ladbar(): void
    {
        $response = $this->get('/embed/v1/codex.js', ['Origin' => 'https://www.gemeinde.example'])->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')->assertHeader('Cross-Origin-Resource-Policy', 'cross-origin')->assertCookieMissing('XSRF-TOKEN');
        $this->assertStringContainsString("customElements.define('eduksx-codex'", (string) $response->getContent());
        $this->assertStringNotContainsString('/*CSS*/', (string) $response->getContent());
        $this->get('/embed/v1/codex.js', ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
    }

    public function test_nur_die_einbettung_darf_in_fremde_rahmen(): void
    {
        $embed = $this->get('/embed/ps-truellikon?farbe=%23cc0000&text="><script>')->assertOk()->assertHeaderMissing('X-Frame-Options')->assertHeaderMissing('X-Codex-Einbettbar');
        $this->assertStringContainsString('frame-ancestors *', (string) $embed->headers->get('Content-Security-Policy'));
        $embed->assertSee('farbe="#cc0000"', false)->assertDontSee('"><script>', false);
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $this->get('/hilfe')->headers->get('Content-Security-Policy'));
        $this->get('/embed/gibt-es-nicht')->assertNotFound();
    }

    #[TestWith(['ps-truellikon'])]
    #[TestWith(['pg-truellikon'])]
    public function test_nachbau_und_iframe(string $org): void
    {
        $this->get("/demo/{$org}")->assertOk();
        $this->get("/demo/{$org}/iframe")->assertOk()->assertSee("/embed/{$org}", false);
    }
}
