<?php

namespace Tests\Feature;

use App\Fachlogik\Rechtsaenderung;
use App\Fachlogik\Textstelle;
use App\Models\Inhaltsaenderung;
use App\Models\User;
use App\Pflege\Freigabe;
use EduKSX\Core\Service\ServiceAccounts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BestandTestCase;

final class SchnittstelleTest extends BestandTestCase
{
    /** @return array<string, array{string, string}> */
    public static function lists(): array
    {
        return array_combine($k = ['municipalities', 'school-communities', 'school-sites', 'publishers', 'sections', 'legal-acts', 'legal-bases', 'publication-sources', 'norm-hierarchies', 'mandatory-documents', 'parent-guide-topics', 'collection-analyses'],
            array_map(fn (string $r, string $s): array => [$r, $s], $k, ['Municipality', 'SchoolCommunity', 'SchoolSite', 'Publisher', 'Section', 'LegalAct', 'LegalBasis', 'PublicationSource', 'NormHierarchy', 'MandatoryDocument', 'ParentGuideTopic', 'CollectionAnalysis']));
    }

    #[DataProvider('lists')]
    public function test_liste_und_einzelabfrage_entsprechen_der_beschreibung(string $resource, string $schema): void
    {
        $page = $this->getJson("/api/v1/{$resource}?limit=2")->assertOk()->assertJsonStructure(['data', 'meta' => ['limit', 'next_cursor', 'has_more'], 'links' => ['next']]);
        $this->assertNotEmpty($page->json('data'));
        $described = array_keys(json_decode((string) file_get_contents(base_path('openapi/codex-v1.json')), true)['components']['schemas'][$schema]['properties']);
        $this->assertSame([], array_diff(array_keys($page->json('data.0')), $described), 'Felder ohne Beschreibung');
        $missing = array_filter(array_diff($described, array_keys($page->json('data.0'))), fn (string $f): bool => ! str_ends_with($f, '_label'));
        $this->assertSame([], array_values($missing), 'Beschriebene Felder fehlen');

        if ($page->json('meta.has_more')) {
            $second = $this->getJson($page->json('links.next'))->assertOk();
            $this->assertNotSame($page->json('data.0.id'), $second->json('data.0.id'));
        }
        $this->getJson("/api/v1/{$resource}/".$page->json('data.0.id'))->assertOk()->assertJsonPath('data.id', $page->json('data.0.id'));
        $this->getJson("/api/v1/{$resource}/gibt-es-nicht")->assertNotFound();
    }

    public function test_filter_sortierung_und_ungueltige_angaben(): void
    {
        $this->getJson('/api/v1/municipalities?district=Andelfingen')->assertOk()->assertJsonPath('data.0.district', 'Andelfingen');
        $names = array_column($this->getJson('/api/v1/municipalities?sort=-name&limit=5')->json('data'), 'name');
        $this->assertGreaterThan($names[1], $names[0]);
        $this->getJson('/api/v1/municipalities?sort=extra')->assertStatus(422);
        $this->getJson('/api/v1/legal-acts?publisher_id=abc')->assertStatus(422);
        $this->getJson('/api/v1/search?q=a')->assertStatus(422);
    }

    public function test_zwischenspeicher_und_kopfzeilen(): void
    {
        $etag = $this->getJson('/api/v1/overview')->assertOk()->headers->get('ETag');
        $this->getJson('/api/v1/overview', ['If-None-Match' => $etag])->assertStatus(304);
        $this->getJson('/api/v1/overview', ['Origin' => 'https://www.gemeinde.example'])->assertHeader('Access-Control-Allow-Origin', '*');
    }

    public function test_erlass_mit_fassungen_text_und_unterschieden(): void
    {
        $act = $this->getJson('/api/v1/legal-acts?citation='.urlencode('LS 412.100'))->assertOk()->json('data.0');
        $versions = $this->getJson("/api/v1/legal-acts/{$act['id']}/versions")->assertOk()->json('data');
        $this->assertSame($act['current_version']['id'], $this->getJson("/api/v1/legal-acts/{$act['id']}/versions?valid_on=".now()->toDateString())->json('data.0.id'));
        $this->getJson("/api/v1/act-versions/{$act['current_version']['id']}/text")->assertOk()->assertJsonPath('data.act_version_id', $act['current_version']['id']);
        $this->get("/api/v1/act-versions/{$act['current_version']['id']}/file")->assertRedirect();
        if (count($versions) > 1) {
            $this->assertNotEmpty($this->getJson("/api/v1/legal-acts/{$act['id']}/differences")->assertOk()->json('data.changes'));
        }
        $this->getJson('/api/v1/citations/resolution?citation='.urlencode('LS 412.100 § 28'))->assertOk()->assertJsonPath('data.location', '§ 28.')->assertJsonPath('data.legal_act_id', $act['id']);
        $this->getJson('/api/v1/citations/resolution?citation='.urlencode('LS 999.999'))->assertNotFound();
        $hits = $this->getJson('/api/v1/search?q=Tagesstrukturen&limit=5')->assertOk()->json('data');
        $this->assertNotEmpty($hits);
    }

    public function test_sammlungen_matrix_und_aenderungen(): void
    {
        $publisher = $this->getJson('/api/v1/publishers?level=municipal&limit=1')->json('data.0');
        $this->assertNotEmpty($this->getJson("/api/v1/publishers/{$publisher['id']}/section-tree")->assertOk()->json('data'));
        $this->getJson("/api/v1/embed/{$publisher['publisher_key']}")->assertOk()->assertJsonStructure(['data' => ['name', 'appearance', 'sections' => [['title', 'children', 'documents']]]]);
        $this->getJson('/api/v1/embed/gibt-es-nicht')->assertNotFound();
        $matrix = $this->getJson("/api/v1/matrix?is_mandatory=1&publisher_keys={$publisher['publisher_key']}")->assertOk();
        $this->assertCount(DB::table('mandatory_documents')->count(), $matrix->json('data.rows'));
        $this->getJson('/api/v1/matrix?publisher_keys=x')->assertStatus(422);
        $changes = $this->getJson('/api/v1/legal-changes')->assertOk()->json('data');
        $this->assertNotEmpty($changes);
        $this->assertLessThan(count($changes), count($this->getJson('/api/v1/legal-changes?since='.now()->subMonths(3)->toDateString())->json('data')));
    }

    public function test_hierarchie_mit_fassungen_vorschlaegen_und_auszug(): void
    {
        $id = $this->getJson('/api/v1/norm-hierarchies?limit=1')->json('data.0.id');
        // Vorschläge nur mit Dienstkonto (CX22)
        $this->getJson("/api/v1/norm-hierarchies/{$id}/suggestions")->assertUnauthorized();
        $this->withToken($this->token(['codex:content_imports.read']))->getJson("/api/v1/norm-hierarchies/{$id}/suggestions")->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson("/api/v1/norm-hierarchies/{$id}/publishers/ps-truellikon")->assertOk()->assertJsonPath('data.hierarchy_key', 'volksschule');
        $this->getJson('/api/v1/norm-hierarchies/by-key/volksschule')->assertOk()->assertJsonPath('data.hierarchy_key', 'volksschule');
        $this->getJson('/api/v1/norm-hierarchies/by-key/volksschule/versions/1')->assertOk();
        $this->getJson('/api/v1/norm-hierarchies/by-key/volksschule/versions/2')->assertNotFound();
        $this->getJson('/api/v1/norm-hierarchies/by-key/volksschule?as_of=1990-01-01')->assertNotFound();
    }

    public function test_liefern_braucht_ein_dienstkonto_mit_recht(): void
    {
        $this->putJson('/api/v1/norm-hierarchies/by-key/volksschule', [])->assertUnauthorized();
        $this->getJson('/api/v1/content-imports')->assertUnauthorized();
        $this->withToken($this->token(['codex:content_imports.read']))->putJson('/api/v1/norm-hierarchies/by-key/volksschule', [])->assertForbidden();
        $this->withToken($this->token(['codex:content_imports.read']))->getJson('/api/v1/content-imports')->assertOk();
    }

    public function test_entwurf_wird_erst_mit_der_freigabe_oeffentlich(): void
    {
        $token = $this->token(['codex:content_imports.read', 'codex:content_imports.write']);
        $url = '/api/v1/norm-hierarchies/by-key/volksschule';
        $entry = $this->getJson($url)->json('data');

        // unverändert geliefert: keine Änderung (idempotent)
        $this->withToken($token)->putJson($url, $entry)->assertCreated()->assertJsonPath('data.items.0.action', 'unchanged');

        $entry['title'] = 'Volksschule (neu)';
        $this->withToken($token)->putJson("{$url}?dry_run=true", $entry)->assertCreated()->assertJsonPath('data.status', 'validated')->assertJsonPath('data.items.0.action', 'update');
        $import = $this->withToken($token)->putJson($url, $entry)->assertCreated()->assertJsonPath('data.status', 'applied')->json('data.id');
        $this->assertNotSame('Volksschule (neu)', $this->getJson($url)->json('data.title'));

        $user = User::query()->create(['name' => 'Test Redaktion', 'email' => 'redaktion@codex.example', 'password' => 'x', 'role' => 'admin']);
        app(Freigabe::class)->publish(Inhaltsaenderung::query()->where('content_import_id', $import)->firstOrFail(), $user, 'Titel ergänzt');
        $this->getJson($url)->assertJsonPath('data.title', 'Volksschule (neu)');
        $this->getJson("{$url}/versions")->assertJsonPath('data.0.version_number', 2)->assertJsonPath('data.0.change_note', 'Titel ergänzt');
        $this->assertNotSame('Volksschule (neu)', $this->getJson("{$url}/versions/1")->json('data.title'));
    }

    public function test_fehlerhafte_lieferung_aendert_nichts(): void
    {
        $token = $this->token(['codex:content_imports.write', 'codex:content_imports.read']);
        $bundle = ['format_version' => '1.0', 'legal_bases' => [['number' => 1]]];
        $response = $this->withToken($token)->postJson('/api/v1/content-imports/bundle?mode=apply', $bundle);
        $response->assertCreated()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.items.0.outcome', 'error');
        $this->withToken($token)->postJson("/api/v1/content-imports/{$response->json('data.id')}/application")->assertStatus(409);
        $this->withToken($token)->postJson('/api/v1/content-imports/bundle', ['unsinn' => 1])->assertStatus(422);
        $this->assertSame(0, DB::table('content_import_items')->where('publication_status', 'draft')->count());
    }

    #[DataProvider('formats')]
    public function test_ausgabe_laesst_sich_wieder_einlesen(string $format, string $name): void
    {
        $content = $this->get("/api/v1/content-exports?format={$format}")->assertOk()->getContent();
        $file = UploadedFile::fake()->createWithContent($name, (string) $content);
        $response = $this->withToken($this->token(['codex:content_imports.write']))->post('/api/v1/content-imports/file', ['file' => $file], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.status', 'validated');
        $this->assertSame(['unchanged'], array_values(array_unique(array_column($response->json('data.items'), 'action'))));
    }

    /** @return array<string, array{string, string}> */
    public static function formats(): array
    {
        return ['JSON' => ['json', 'inhalte.json'], 'Excel' => ['xlsx', 'inhalte.xlsx'], 'CSV' => ['csv', 'inhalte.zip']];
    }

    /** @param  list<string>  $scopes */
    private function token(array $scopes): string
    {
        $admin = User::query()->create(['name' => 'Test Admin', 'email' => uniqid().'@codex.example', 'password' => 'x', 'role' => 'admin']);
        $admin->forceFill(['two_factor_secret' => 'x', 'two_factor_confirmed_at' => now()])->save();
        $service = app(ServiceAccounts::class);

        return $service->createToken($admin, $service->create($admin, 'Recherche', 'Test', $scopes), 'Test', 30)['plain'];
    }

    public function test_anker_je_bestimmung(): void
    {
        foreach (['§ 28.' => 'par-28', '§ 28 a. Titel' => 'par-28a', 'Art. 12bis' => 'art-12bis', 'Art. 1' => 'art-1', 'Ingress' => null] as $location => $anchor) {
            $this->assertSame($anchor, Textstelle::anchor($location));
        }
        $this->assertStringEndsWith('#par-28', (string) $this->getJson('/api/v1/citations/resolution?citation='.urlencode('LS 412.100 § 28'))->json('data.url'));
    }

    public function test_empfaenger_der_mitteilungen(): void
    {
        $url = '/api/v1/publishers/ps-truellikon/notification-recipients';
        $this->getJson($url)->assertUnauthorized();
        $token = $this->token(['codex:change_review_items.read', 'codex:change_review_items.write']);
        $this->withToken($token)->getJson($url)->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('data.0.is_active', true);
        $this->withToken($token)->putJson($url, ['recipients' => [['recipient_role' => 'chef', 'notify_on' => 'all', 'is_active' => true]]])->assertUnprocessable();
        $this->withToken($token)->putJson($url, ['recipients' => [['recipient_role' => 'school_board', 'email' => 'schulpflege@gemeinde.example', 'notify_on' => 'all', 'is_active' => true]]])
            ->assertOk()->assertJsonPath('data.0.is_active', false)->assertJsonPath('data.1.email', 'schulpflege@gemeinde.example');
        $this->withToken($this->token(['codex:change_review_items.read']))->putJson($url, ['recipients' => []])->assertForbidden();
    }

    public function test_pruefauftraege_lesen_und_stand_setzen(): void
    {
        app(Rechtsaenderung::class)->createReviews();
        $this->getJson('/api/v1/change-review-items')->assertUnauthorized();
        $token = $this->token(['codex:change_review_items.read', 'codex:change_review_items.write']);
        $item = $this->withToken($token)->getJson('/api/v1/change-review-items?limit=1&status=open')->assertOk()->assertJsonStructure(['data' => [['id', 'publisher_id', 'legal_act_id', 'changed_locations', 'status_label']], 'meta', 'links'])->json('data.0');
        $this->assertArrayNotHasKey('checked_by_id', $item);
        $this->withToken($token)->getJson("/api/v1/change-review-items?difference_id={$item['difference_id']}")->assertOk()->assertJsonPath('data.0.difference_id', $item['difference_id']);
        $this->withToken($token)->getJson('/api/v1/change-review-items?status=erledigt')->assertUnprocessable();
        $url = "/api/v1/change-review-items/{$item['id']}";
        $etag = (string) $this->withToken($token)->getJson($url)->assertOk()->headers->get('ETag');

        $this->withToken($token)->patchJson($url, ['status' => 'adapted'])->assertStatus(428);
        $this->withToken($token)->patchJson($url, ['status' => 'adapted', 'publisher_id' => $item['publisher_id']], ['If-Match' => $etag])->assertUnprocessable();
        $this->withToken($token)->patchJson($url, ['status' => 'erledigt'], ['If-Match' => $etag])->assertUnprocessable();
        $new = $this->withToken($token)->patchJson($url, ['status' => 'adapted', 'note' => 'Beschluss 12'], ['If-Match' => $etag, 'Content-Type' => 'application/merge-patch+json'])
            ->assertOk()->assertJsonPath('data.status', 'adapted')->assertJsonPath('data.note', 'Beschluss 12')->headers->get('ETag');
        $this->assertNotSame($etag, $new);
        $this->withToken($token)->patchJson($url, ['status' => 'open'], ['If-Match' => $etag])->assertStatus(412);
        $this->withToken($token)->patchJson($url, ['status' => 'not_relevant'], ['If-Match' => $new])->assertOk()->assertJsonPath('data.note', 'Beschluss 12');
        $this->withToken($token)->patchJson($url, ['status' => 'open'], ['If-Match' => '*'])->assertOk()->assertJsonPath('data.note', null)->assertJsonPath('data.checked_at', null);
        $this->withToken($token)->getJson('/api/v1/change-review-items/gibt-es-nicht')->assertNotFound();
        $this->withToken($this->token(['codex:change_review_items.read']))->patchJson($url, ['status' => 'adapted'], ['If-Match' => '*'])->assertForbidden();
    }

    public function test_relevanz_eines_pflichtdokuments_setzen(): void
    {
        $key = (string) DB::table('mandatory_documents')->where('content_status', 'published')->orderBy('position')->value('document_key');
        $url = "/api/v1/publishers/ps-truellikon/mandatory-documents/{$key}/relevance";
        $this->putJson($url, ['is_relevant' => true])->assertUnauthorized();
        $this->withToken($this->token(['codex:content_imports.write']))->putJson($url, ['is_relevant' => true])->assertForbidden();
        $token = $this->token(['codex:mandatory_document_assessments.write']);
        $this->withToken($token)->putJson($url, ['is_relevant' => false])->assertUnprocessable();
        $this->withToken($token)->putJson($url, ['is_relevant' => false, 'reason' => 'regulated_elsewhere', 'note' => 'Organisationsstatut'])
            ->assertOk()->assertJsonPath('data.is_relevant', false)->assertJsonPath('data.reason', 'regulated_elsewhere')->assertJsonPath('data.reason_label', 'anderswo geregelt')->assertJsonMissingPath('data.decided_by_id');
        $this->withToken($token)->putJson($url, ['is_relevant' => true])->assertOk()->assertJsonPath('data.is_relevant', true)->assertJsonPath('data.reason', null);
        $this->withToken($token)->putJson(str_replace($key, 'gibt-es-nicht', $url), ['is_relevant' => true])->assertNotFound();
    }
}
