<?php

namespace App\Console\Commands;

use App\Support\Loeschfristen;
use Illuminate\Console\Command;

/** Löschfristen anwenden; ohne Einschalten in der Administration oder mit --trocken nur anzeigen. */
class LoeschfristenCommand extends Command
{
    protected $signature = 'codex:loeschfristen {--trocken : nur anzeigen, nichts löschen}';

    protected $description = 'Löschfristen anwenden (Konten, Angaben prüfen, Lieferungen, Verlauf)';

    public function handle(Loeschfristen $retention): int
    {
        $dry = $this->option('trocken') || ! $retention->active();
        foreach ($retention->run($dry) as $row) {
            $this->line("{$row['anzahl']} × {$row['was']} ({$row['frist']})");
        }
        $this->info($dry ? 'Probelauf: Nichts wurde gelöscht.'.($retention->active() ? '' : ' Einschalten unter Administration › Betrieb.') : 'Die Löschfristen sind angewendet.');

        return self::SUCCESS;
    }
}
