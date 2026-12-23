<?php

namespace Tests;

use App\Support\Bereiche;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();   // Tests laufen ohne gebautes Frontend
        Bereiche::flush();
    }
}
