<?php

namespace App\Console\Commands;

use App\Bestand\Importer;
use App\Fachlogik\Rechtsaenderung;
use EduKSX\Core\Data\DataChanges;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Mitgelieferten Datenbestand übernehmen (#21); ein bearbeiteter Bestand bleibt ohne --ersetzen unverändert. */
class BestandCommand extends Command
{
    protected $signature = 'codex:bestand {--ersetzen : bestehende Inhalte samt Änderungen der Redaktion ersetzen}';

    protected $description = 'Mitgelieferten Datenbestand (database/bestand) in die Datenbank übernehmen';

    public function handle(Importer $importer, Rechtsaenderung $changes): int
    {
        if (DB::table('municipalities')->exists() && ! $this->option('ersetzen')) {
            $this->info('Der Bestand ist schon übernommen. Mit --ersetzen wird er neu geschrieben.');

            return self::SUCCESS;
        }
        if ($this->option('ersetzen') && DB::table('municipalities')->exists() && $this->input->isInteractive()
            && ! $this->confirm('Alle Inhalte und Änderungen der Redaktion werden ersetzt. Fortfahren?')) {
            return self::FAILURE;
        }
        $counts = DataChanges::withSource('import', fn (): array => $importer->run());
        foreach ($counts as $table => $count) {
            $this->line(sprintf('  %-34s %6d', $table, $count));
        }
        $this->info(array_sum($counts).' Zeilen übernommen, '.$changes->createReviews().' Prüfaufträge angelegt.');

        return self::SUCCESS;
    }
}
