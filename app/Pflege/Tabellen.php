<?php

namespace App\Pflege;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options as ReaderOptions;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Options as WriterOptions;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;
use ZipArchive;

/** Inhaltspaket als Excel-Arbeitsmappe oder ZIP mit CSV-Dateien, in beide Richtungen (Importvorlage, CDX-F-21/22). */
final class Tabellen
{
    /** Mehrere Werte in einer Zelle, z. B. Ebenen oder Fragen */
    private const SEPARATOR = ' | ';

    private const MAX_ROWS = 10000;

    /** Entpackt höchstens so gross (Schutz vor präparierten ZIP-Dateien) */
    private const MAX_UNPACKED = 50 * 1024 * 1024;

    /**
     * @param  array<string, mixed>  $bundle
     * @return array<string, list<array<string, mixed>>>
     */
    public static function sheets(array $bundle): array
    {
        $out = array_fill_keys(array_keys(Format::SHEETS), []);
        $add = function (string $sheet, array $row) use (&$out): void {
            $out[$sheet][] = array_map(fn (mixed $v): mixed => is_array($v) ? implode(self::SEPARATOR, $v) : $v, array_replace(array_fill_keys(Format::SHEETS[$sheet], null), array_intersect_key($row, array_flip(Format::SHEETS[$sheet]))));
        };
        $add('info', $bundle);
        foreach ($bundle['norm_hierarchies'] ?? [] as $h) {
            $add('hierarchien', $h);
            foreach ($h['nodes'] ?? [] as $node) {
                $add('knoten', ['hierarchy_key' => $h['hierarchy_key'], ...$node]);
                foreach ($node['links'] ?? [] as $link) {
                    $add('beschluesse', ['hierarchy_key' => $h['hierarchy_key'], 'node_key' => $node['node_key'], ...$link]);
                }
            }
            foreach ($h['edges'] ?? [] as $edge) {
                $add('verbindungen', ['hierarchy_key' => $h['hierarchy_key'], ...$edge]);
                foreach ($edge['evidences'] ?? [] as $evidence) {
                    $add('belege', ['hierarchy_key' => $h['hierarchy_key'], 'from_node_key' => $edge['from_node_key'], 'to_node_key' => $edge['to_node_key'], ...$evidence]);
                }
            }
        }
        foreach ($bundle['parent_guide_topics'] ?? [] as $topic) {
            $add('elternthemen', $topic);
            foreach ($topic['provisions'] ?? [] as $provision) {
                $add('elternstellen', ['topic_key' => $topic['topic_key'], ...$provision]);
            }
            foreach ($topic['notes'] ?? [] as $note) {
                $add('hinweise', ['topic_key' => $topic['topic_key'], ...$note]);
            }
        }
        foreach ($bundle['mandatory_documents'] ?? [] as $document) {
            $add('pflichtdokumente', $document);
        }
        foreach ($bundle['legal_bases'] ?? [] as $basis) {
            $add('rechtsgrundlagen', $basis);
        }
        foreach ($bundle['template_entries'] ?? [] as $entry) {
            $add('muster', $entry);
        }
        foreach ($bundle['delete_keys'] ?? [] as $list => $keys) {
            foreach ($keys as $key) {
                $add('loeschen', ['content_type' => $list, 'content_key' => $key]);
            }
        }

        return $out;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $sheets
     * @return array<string, mixed>
     */
    public static function bundle(array $sheets): array
    {
        $list = fn (mixed $value): array => array_values(array_filter(array_map(trim(...), explode('|', (string) $value)), fn (string $v): bool => $v !== ''));
        $info = $sheets['info'][0] ?? [];
        $bundle = ['format_version' => ($info['format_version'] ?? '') === '' ? Format::VERSION : $info['format_version'], 'research_note' => $info['research_note'] ?? null, 'sources' => $list($info['sources'] ?? '')];

        $hierarchies = [];
        foreach ($sheets['hierarchien'] ?? [] as $row) {
            $hierarchies[$row['hierarchy_key']] = [...$row, 'levels' => $list($row['levels'] ?? ''), 'nodes' => [], 'edges' => []];
        }
        // Zeilen zu einem unbekannten Eintrag: als Eintrag ohne Titel aufnehmen, dann meldet die Prüfung das fehlende Pflichtfeld
        foreach ($sheets['knoten'] ?? [] as $row) {
            $key = $row['hierarchy_key'];
            unset($row['hierarchy_key']);
            $hierarchies[$key] ??= ['hierarchy_key' => $key, 'nodes' => [], 'edges' => []];
            $hierarchies[$key]['nodes'][$row['node_key']] = $row;
        }
        foreach ($sheets['beschluesse'] ?? [] as $row) {
            $hierarchies[$row['hierarchy_key']]['nodes'][$row['node_key']] ??= ['node_key' => $row['node_key']];
            $hierarchies[$row['hierarchy_key']]['nodes'][$row['node_key']]['links'][] = array_intersect_key($row, Format::FIELDS['links']);
        }
        foreach ($sheets['verbindungen'] ?? [] as $row) {
            $key = $row['hierarchy_key'];
            unset($row['hierarchy_key']);
            $hierarchies[$key] ??= ['hierarchy_key' => $key, 'nodes' => [], 'edges' => []];
            $hierarchies[$key]['edges'][$row['from_node_key'].'>'.$row['to_node_key']] = $row;
        }
        foreach ($sheets['belege'] ?? [] as $row) {
            $edge = $row['from_node_key'].'>'.$row['to_node_key'];
            $hierarchies[$row['hierarchy_key']]['edges'][$edge] ??= ['from_node_key' => $row['from_node_key'], 'to_node_key' => $row['to_node_key']];
            $hierarchies[$row['hierarchy_key']]['edges'][$edge]['evidences'][] = array_intersect_key($row, Format::FIELDS['evidences']);
        }
        foreach ($hierarchies as $key => $h) {
            $bundle['norm_hierarchies'][] = ['hierarchy_key' => $key, ...$h, 'nodes' => array_values($h['nodes'] ?? []), 'edges' => array_values($h['edges'] ?? [])];
        }

        $topics = [];
        foreach ($sheets['elternthemen'] ?? [] as $row) {
            $topics[$row['topic_key']] = [...$row, 'questions' => $list($row['questions'] ?? ''), 'hierarchy_keys' => $list($row['hierarchy_keys'] ?? '')];
        }
        foreach (['elternstellen' => 'provisions', 'hinweise' => 'notes'] as $sheet => $field) {
            foreach ($sheets[$sheet] ?? [] as $row) {
                $topics[$row['topic_key']] ??= ['topic_key' => $row['topic_key']];
                $topics[$row['topic_key']][$field][] = array_intersect_key($row, Format::FIELDS[$field]);
            }
        }
        $bundle['parent_guide_topics'] = array_values($topics);
        $bundle['mandatory_documents'] = $sheets['pflichtdokumente'] ?? [];
        $bundle['legal_bases'] = $sheets['rechtsgrundlagen'] ?? [];
        $bundle['template_entries'] = $sheets['muster'] ?? [];
        foreach ($sheets['loeschen'] ?? [] as $row) {
            $bundle['delete_keys'][(string) $row['content_type']][] = $row['content_key'];
        }

        return $bundle;
    }

    /** @param  array<string, list<array<string, mixed>>>  $sheets */
    public static function xlsx(array $sheets): string
    {
        return self::temporary('xlsx', function (string $path) use ($sheets): void {
            $writer = new Writer(new WriterOptions);
            $writer->openToFile($path);
            $bold = (new Style)->withFontBold(true);
            $first = true;
            foreach ($sheets as $name => $rows) {
                $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
                $sheet->setName($name);
                $first = false;
                $writer->addRow(Row::fromValuesWithStyle(Format::SHEETS[$name], $bold));
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues(array_map(self::cell(...), array_values($row))));
                }
            }
            $writer->close();
        });
    }

    /** @param  array<string, list<array<string, mixed>>>  $sheets */
    public static function csv(array $sheets): string
    {
        return self::temporary('zip', function (string $path) use ($sheets): void {
            $zip = new ZipArchive;
            $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            foreach ($sheets as $name => $rows) {
                $stream = fopen('php://temp', 'r+') ?: throw new \RuntimeException('Zwischenspeicher nicht verfügbar.');
                fwrite($stream, "\u{FEFF}");
                foreach ([Format::SHEETS[$name], ...array_map(fn (array $r): array => array_map(self::cell(...), array_values($r)), $rows)] as $line) {
                    fputcsv($stream, $line, ';', '"', '', "\r\n");
                }
                rewind($stream);
                $zip->addFromString("{$name}.csv", (string) stream_get_contents($stream));
                fclose($stream);
            }
            $zip->close();
        });
    }

    /**
     * Hochgeladene Datei (JSON, XLSX, ZIP mit CSV) in ein Inhaltspaket.
     *
     * @return array{bundle: array<array-key, mixed>, kind: 'json'|'xlsx'|'csv'}
     */
    public static function read(UploadedFile $file): array
    {
        $path = (string) $file->getRealPath();
        try {
            return match (strtolower($file->getClientOriginalExtension())) {
                'json' => ['bundle' => (array) json_decode((string) file_get_contents($path), true, 32, JSON_THROW_ON_ERROR), 'kind' => 'json'],
                'xlsx' => ['bundle' => self::bundle(self::readXlsx($path)), 'kind' => 'xlsx'],
                'zip' => ['bundle' => self::bundle(self::readCsv($path)), 'kind' => 'csv'],
                default => throw ValidationException::withMessages(['file' => 'Erlaubt sind JSON, Excel (.xlsx) und ZIP mit CSV-Dateien.']),
            };
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable) {
            throw ValidationException::withMessages(['file' => 'Die Datei lässt sich nicht lesen. Bitte die Vorlage verwenden.']);
        }
    }

    /** @return array<string, list<array<string, mixed>>> */
    private static function readXlsx(string $path): array
    {
        self::assertSmall($path);
        $reader = new Reader(new ReaderOptions);
        $reader->open($path);
        $out = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $lines = [];
            foreach ($sheet->getRowIterator() as $row) {
                $lines[] = array_map(fn (mixed $v): string => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : (is_bool($v) ? ($v ? '1' : '0') : (is_scalar($v) ? (string) $v : '')), $row->toArray());
                self::assertRows(count($lines));
            }
            $out += self::sheet($sheet->getName(), $lines);
        }
        $reader->close();

        return $out;
    }

    /** @return array<string, list<array<string, mixed>>> */
    private static function readCsv(string $path): array
    {
        self::assertSmall($path);
        $zip = new ZipArchive;
        $zip->open($path);
        $out = [];
        foreach (array_keys(Format::SHEETS) as $name) {
            $text = $zip->getFromName("{$name}.csv");
            if ($text === false) {
                continue;
            }
            $text = (string) preg_replace('/^\x{FEFF}/u', '', $text);
            $separator = substr_count(strtok($text, "\n") ?: '', ';') > 0 ? ';' : ',';
            $stream = fopen('php://temp', 'r+') ?: throw new \RuntimeException('Zwischenspeicher nicht verfügbar.');
            fwrite($stream, $text);
            rewind($stream);
            $lines = [];
            while (($line = fgetcsv($stream, null, $separator, '"', '')) !== false) {
                $lines[] = array_map(strval(...), $line);
                self::assertRows(count($lines));
            }
            fclose($stream);
            $out += self::sheet($name, $lines);
        }
        $zip->close();

        return $out;
    }

    /**
     * Zeilen eines Blatts nach Spaltennamen; unbekannte Blätter zählen nicht, unbekannte Spalten sind ein Fehler.
     *
     * @param  list<array<array-key, string>>  $lines
     * @return array<string, list<array<string, mixed>>>
     */
    private static function sheet(string $name, array $lines): array
    {
        $columns = Format::SHEETS[$name] ?? null;
        if ($columns === null || $lines === []) {
            return [];
        }
        $header = array_map(trim(...), array_values(array_shift($lines)));
        while ($header !== [] && end($header) === '') {
            array_pop($header);
        }
        $unknown = array_diff($header, [...$columns, ...Format::IGNORED]);
        if ($unknown !== [] || array_unique($header) !== $header) {
            throw ValidationException::withMessages(['file' => "Blatt «{$name}»: unbekannte oder doppelte Spalte ".implode(', ', $unknown).'.']);
        }
        $rows = [];
        foreach ($lines as $line) {
            $row = [];
            foreach ($header as $i => $column) {
                $value = trim(self::original($line[$i] ?? ''));
                if (in_array($column, $columns, true)) {
                    $row[$column] = $value === '' ? null : $value;
                }
            }
            if (array_filter($row, fn (?string $v): bool => $v !== null) !== []) {
                $rows[] = [...array_fill_keys($columns, null), ...$row];
            }
        }

        return [$name => $rows];
    }

    /** Text, den eine Tabellenkalkulation als Formel lesen würde, mit Hochkomma entschärfen. */
    private static function cell(mixed $value): string|int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        $text = is_scalar($value) ? (string) $value : '';

        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'{$text}" : $text;
    }

    private static function original(string $value): string
    {
        return preg_match("/^'[=+\-@\t\r]/", $value) === 1 ? substr($value, 1) : $value;
    }

    private static function assertRows(int $count): void
    {
        if ($count > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => 'Höchstens '.self::MAX_ROWS.' Zeilen je Blatt.']);
        }
    }

    private static function assertSmall(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist beschädigt.']);
        }
        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += $zip->statIndex($i)['size'] ?? 0;
        }
        $zip->close();
        if ($size > self::MAX_UNPACKED) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist entpackt zu gross.']);
        }
    }

    /** @param  callable(string): void  $write */
    private static function temporary(string $extension, callable $write): string
    {
        $path = sys_get_temp_dir().'/codex-'.bin2hex(random_bytes(8)).".{$extension}";
        try {
            $write($path);

            return (string) file_get_contents($path);
        } finally {
            File::delete($path);
        }
    }
}
