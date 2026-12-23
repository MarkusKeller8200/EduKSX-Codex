<?php

namespace App\Console\Commands;

use App\Fachlogik\Mitteilungen;
use Illuminate\Console\Command;

/** Rechtsänderungen melden; verschickt nur, wenn die Administration es eingeschaltet hat. */
class MitteilungenCommand extends Command
{
    protected $signature = 'codex:mitteilungen {--trocken : nur anzeigen, nichts verschicken}';

    protected $description = 'Gesammelte Mitteilungen bei Rechtsänderungen verschicken';

    public function handle(Mitteilungen $notices): int
    {
        if ($this->option('trocken')) {
            foreach ($notices->pending() as $entry) {
                $this->line($entry['name'].': '.($entry['adressen'] === [] ? 'keine Adresse hinterlegt' : count($entry['adressen']).' E-Mails'));
            }

            return self::SUCCESS;
        }
        ['verschickt' => $sent, 'gescheitert' => $failed] = $notices->send();
        $this->info("{$sent} Mitteilungen verschickt, {$failed} gescheitert.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
