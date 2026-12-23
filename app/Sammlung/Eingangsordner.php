<?php

namespace App\Sammlung;

use App\Models\Publisher;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use SplFileInfo;

/**
 * Überwachter Ordner je Sammlung (#52, CX16): Was dort liegt, kommt in den Eingangskorb. Der Ordner darf mit OneDrive, Dropbox
 * oder einer Netzablage abgeglichen sein; Codex kennt davon nur den Ordner und braucht keine Zugangsdaten.
 */
final class Eingangsordner
{
    public const DONE = 'erledigt';

    public const REJECTED = 'abgelehnt';

    /** Jüngere Dateien werden vielleicht noch geschrieben */
    private const SETTLED = 60;

    /** Je Lauf und Sammlung; der Rest folgt beim nächsten Lauf */
    private const MAX_FILES = 100;

    public function __construct(private readonly Eingangskorb $inbox) {}

    /** @return list<array{sammlung: string, name: string, ergebnis: string, text: string}> */
    public function run(string $root): array
    {
        $out = [];
        foreach (Publisher::query()->where('level', 'municipal')->whereNull('deleted_at')->orderBy('publisher_key')->get() as $publisher) {
            $folder = "{$root}/{$publisher->publisher_key}";
            if (! is_dir($folder) || is_link($folder)) {
                continue;
            }
            foreach ($this->files($folder) as $file) {
                foreach ($this->take($publisher, $file) as $result) {
                    $out[] = ['sammlung' => $publisher->publisher_key, ...$result];
                }
            }
        }

        return $out;
    }

    /** @return list<SplFileInfo> PDF und ZIP direkt im Ordner, älteste zuerst */
    private function files(string $folder): array
    {
        $files = array_filter(File::files($folder), fn (SplFileInfo $f): bool => ! $f->isLink() && in_array(strtolower($f->getExtension()), ['pdf', 'zip'], true) && $f->getMTime() <= time() - self::SETTLED);
        usort($files, fn (SplFileInfo $a, SplFileInfo $b): int => [$a->getMTime(), $a->getFilename()] <=> [$b->getMTime(), $b->getFilename()]);

        return array_slice($files, 0, self::MAX_FILES);
    }

    /** @return list<array{name: string, ergebnis: string, text: string}> */
    private function take(Publisher $publisher, SplFileInfo $file): array
    {
        $name = $file->getFilename();
        $text = null;
        $rejected = fn (string $why): array => [['name' => $name, 'ergebnis' => 'abgelehnt', 'text' => $why]];
        if (! is_writable($file->getPath())) {
            // Ohne Verschieben käme dieselbe Datei bei jedem Lauf wieder
            return $rejected('Der Ordner ist für Codex schreibgeschützt.');
        }
        if (strtolower($file->getExtension()) === 'zip') {
            try {
                $results = $this->inbox->takeZip($publisher, $file->getPathname(), null);
            } catch (ValidationException $e) {
                $results = $rejected($e->getMessage());
            }
        } elseif ($file->getSize() > Ablage::MAX_KILOBYTES * 1024) {
            $results = $rejected('Die Datei ist grösser als 25 MB.');
        } else {
            $text = array_find([$file->getPath().'/'.$file->getBasename(".{$file->getExtension()}").'.md'], fn (string $p): bool => is_file($p) && ! is_link($p) && filesize($p) <= 2 * 1024 * 1024);
            $results = [$this->inbox->take($publisher, $name, (string) file_get_contents($file->getPathname()), $text === null ? null : (string) file_get_contents($text), 'folder', null)];
        }
        $target = array_all($results, fn (array $r): bool => $r['ergebnis'] === 'abgelehnt') ? self::REJECTED : self::DONE;
        foreach (array_filter([$file->getPathname(), $text]) as $path) {
            self::move($path, $file->getPath()."/{$target}");
        }

        return $results;
    }

    /** Verschieben statt löschen; gleiche Namen erhalten einen Zeitstempel. */
    private static function move(string $path, string $folder): void
    {
        File::ensureDirectoryExists($folder);
        $target = $folder.'/'.basename($path);
        if (file_exists($target)) {
            $target = $folder.'/'.now()->format('Ymd-His').' '.basename($path);
        }
        rename($path, $target);
    }
}
