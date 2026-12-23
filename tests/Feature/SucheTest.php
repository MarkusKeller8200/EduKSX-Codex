<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Seite «Suche» (#49, CDX-F-04, CDX-F-07) */
final class SucheTest extends TestCase
{
    public function test_treffer_mit_stelle_auszug_und_filter(): void
    {
        $this->get('/suche')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component('suche')->where('ergebnis', null)->has('themen'));
        $hits = $this->hits(['q' => 'Tagesstrukturen']);
        $this->assertNotEmpty($hits);
        $text = array_find($hits, fn (array $h): bool => $h['location'] !== null && $h['type'] === 'legal_act') ?? $this->fail('kein Treffer im Text');
        $this->assertStringContainsStringIgnoringCase('Tagesstrukturen', $text['title'].$text['excerpt']);
        $this->assertStringContainsString('#', $text['url']);
        $this->assertSame(['Kanton Zürich'], array_values(array_unique(array_column($this->hits(['q' => 'Tagesstrukturen', 'ebene' => 'cantonal']), 'publisher_name'))));
        $name = DB::table('publishers')->where('publisher_key', 'ps-truellikon')->value('name');
        $this->assertSame([$name], array_values(array_unique(array_column($this->hits(['q' => 'reglement', 'org' => 'ps-truellikon']), 'publisher_name'))));
        // Thema: weniger als alles, aber Kanton und Gemeinden
        $all = $this->hits(['q' => 'Schule']);
        $topic = $this->hits(['q' => 'Schule', 'thema' => 'volksschule']);
        $this->assertNotEmpty($topic);
        $this->assertLessThan(count($all), count($topic));
        // Mehrere Wörter: der Auszug zeigt den Absatz mit den meisten davon
        foreach (array_filter($this->hits(['q' => 'Schulpflege Organisation', 'ebene' => 'cantonal']), fn (array $h): bool => $h['excerpt'] !== '') as $hit) {
            $this->assertMatchesRegularExpression('/schulpflege|organisation/iu', $hit['excerpt']);
        }
    }

    public function test_fundstelle_fuehrt_direkt_zur_bestimmung(): void
    {
        $this->get('/suche?q='.urlencode('LS 412.100 § 28'))->assertInertia(fn (AssertableInertia $p) => $p->where('ergebnis.fundstelle.location', '§ 28.')->where('ergebnis.fundstelle.url', fn (string $url): bool => str_ends_with($url, '#par-28'))->has('ergebnis.treffer', 0));
        $this->get('/suche?q='.urlencode('LS 999.999'))->assertInertia(fn (AssertableInertia $p) => $p->where('ergebnis.fundstelle', null)->where('ergebnis.ist_fundstelle', true));
    }

    public function test_stichtag_zeigt_die_damals_gueltige_fassung(): void
    {
        $versions = DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->where('citation', 'LS 412.100')->whereNotNull('valid_until')->whereNotNull('text_markdown')->orderByDesc('valid_from')->first(['valid_from', 'label']) ?? $this->fail('keine frühere Fassung');
        $this->get('/suche?q='.urlencode('LS 412.100 § 1')."&stichtag={$versions->valid_from}")->assertInertia(fn (AssertableInertia $p) => $p->where('ergebnis.fundstelle.version_label', $versions->label));
        $this->get('/suche?q='.urlencode('LS 412.100 § 1'))->assertInertia(fn (AssertableInertia $p) => $p->where('ergebnis.fundstelle.version_label', fn (string $label): bool => $label !== $versions->label));
    }

    public function test_falsche_filter_stoeren_nicht(): void
    {
        $this->get('/suche?q=x&ebene=egal&stichtag=31.12.2026&org=gibt-es-nicht&thema[]=a')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->where('ergebnis', null)->where('filter', ['org' => null, 'ebene' => null, 'thema' => null, 'stichtag' => null]));
        $this->get('/suche?q[]=a')->assertOk();
        $this->assertSame([], $this->hits(['q' => '%%']));
    }

    /**
     * @param  array<string, string>  $query
     * @return list<array<string, mixed>>
     */
    private function hits(array $query): array
    {
        $result = $this->get('/suche?'.http_build_query($query))->assertOk()->inertiaProps('ergebnis');

        return $result['treffer'];
    }
}
