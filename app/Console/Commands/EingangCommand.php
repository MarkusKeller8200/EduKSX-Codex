<?php

namespace App\Console\Commands;

use App\Sammlung\Eingangsordner;
use Illuminate\Console\Command;

/** Dateien aus dem überwachten Ordner in den Eingangskorb nehmen (#52) */
class EingangCommand extends Command
{
    protected $signature = 'codex:eingang';

    protected $description = 'Dateien aus dem überwachten Ordner (CODEX_EINGANG_PFAD) in den Eingangskorb nehmen';

    public function handle(Eingangsordner $folder): int
    {
        $root = (string) config('codex.intake_folder');
        if ($root === '') {
            return self::SUCCESS;
        }
        if (! is_dir($root)) {
            $this->error('Der überwachte Ordner ist nicht vorhanden.');

            return self::FAILURE;
        }
        foreach ($folder->run($root) as $r) {
            $this->line("{$r['sammlung']}: {$r['name']} – {$r['text']}");
        }

        return self::SUCCESS;
    }
}
