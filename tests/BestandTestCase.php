<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tests mit dem mitgelieferten Bestand: einmal je Lauf übernommen, jeder Test in einer zurückgerollten Transaktion. */
abstract class BestandTestCase extends TestCase
{
    use DatabaseTransactions;

    private static bool $loaded = false;

    protected function beforeRefreshingDatabase(): void {}

    protected function setUpTraits(): array
    {
        if (! self::$loaded) {
            $this->artisan('migrate:fresh', ['--force' => true]);
            $this->artisan('codex:bestand', ['--no-interaction' => true])->run();
            $this->app[Kernel::class]->setArtisan(null);
            self::$loaded = true;
        } elseif (! Schema::hasTable('municipalities') || DB::table('municipalities')->doesntExist()) {
            self::fail('Der Bestand fehlt: Ein anderer Test hat die Datenbank geleert.');
        }

        return parent::setUpTraits();
    }
}
