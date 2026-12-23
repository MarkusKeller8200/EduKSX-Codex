<?php

namespace App\Console\Commands;

use App\Nachfuehrung\Nachfuehrung;
use EduKSX\Core\Settings\Settings;
use Illuminate\Console\Command;

/** Neue Fassungen bei Fedlex und ZH-Lex suchen und als Entwurf ablegen; öffentlich erst nach der Freigabe. */
class NachfuehrenCommand extends Command
{
    protected $signature = 'codex:nachfuehren {fundstelle?* : nur diese, z. B. "SR 210" "LS 412.100"} {--trocken : nur melden, nichts speichern} {--geplant : nur, wenn unter Administration › Betrieb eingeschaltet}';

    protected $description = 'Bundes- und Kantonsrecht auf neue Fassungen prüfen';

    public function handle(Nachfuehrung $updates, Settings $settings): int
    {
        if ($this->option('geplant') && ! $settings->enabled(Nachfuehrung::SETTING)) {
            return self::SUCCESS;
        }
        /** @var list<string> $only */
        $only = (array) $this->argument('fundstelle');
        $result = $updates->run((bool) $this->option('trocken'), $only);
        foreach ($result['neu'] as $line) {
            $this->line("Neu: {$line}");
        }
        foreach ($result['fehler'] as $line) {
            $this->warn("Fehler: {$line}");
        }
        $this->info("{$result['geprueft']} Erlasse geprüft, ".count($result['neu']).' neue Fassungen'.($this->option('trocken') ? ' (Probelauf, nichts gespeichert).' : ' als Entwurf.'));

        return $result['fehler'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
