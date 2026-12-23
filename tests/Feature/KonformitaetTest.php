<?php

namespace Tests\Feature;

use EduKSX\Core\Testing\AssertsConformance;
use Tests\BestandTestCase;

final class KonformitaetTest extends BestandTestCase
{
    use AssertsConformance;

    public function test_datenbank(): void
    {
        $this->assertDatabaseConforms();
    }

    public function test_grundlagen_der_schnittstelle(): void
    {
        $this->assertApiBasicsConform();
    }

    public function test_beschreibung_passt_zu_den_routen(): void
    {
        $this->assertOpenApiConforms(base_path('openapi/codex-v1.json'));
    }

    public function test_steckbrief_und_zustand(): void
    {
        $this->assertPlatformEndpointsConform();
    }

    public function test_pflichtspalten(): void
    {
        $this->assertRequiredColumnsConform();
    }

    public function test_beschreibungen(): void
    {
        $this->assertDescriptionsComplete();
    }

    public function test_datenklassen(): void
    {
        $this->assertDataClassesComplete();
    }

    public function test_protokoll_maskiert_personendaten(): void
    {
        $this->assertLoggingMasksPersonalData('single');
    }

    public function test_klassifizierung(): void
    {
        $this->assertClassificationConforms();
    }

    public function test_rollen(): void
    {
        $this->assertRolesConform();
    }
}
