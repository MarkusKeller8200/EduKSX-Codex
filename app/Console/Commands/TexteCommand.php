<?php

namespace App\Console\Commands;

use App\Models\Fassung;
use App\Models\Publisher;
use App\Sammlung\Original;
use App\Sammlung\PdfText;
use Illuminate\Console\Command;
use Illuminate\Support\Sleep;

/**
 * Ersterfassung (#51, CX9, CX13): Text aller geltenden Dokumente einer Sammlung aus den PDF lesen, auch von der Website der
 * Gemeinde. Alles bleibt Entwurf, bis ein Mensch es in der Redaktion freigibt.
 */
class TexteCommand extends Command
{
    protected $signature = 'codex:texte {sammlung : Schlüssel, z. B. ps-truellikon} {--hoechstens=200 : so viele Dokumente je Lauf}';

    protected $description = 'Text aller Dokumente einer Sammlung ohne Text aus den PDF lesen, als Entwurf';

    public function handle(): int
    {
        $publisher = Publisher::query()->where('publisher_key', $this->argument('sammlung'))->where('level', 'municipal')->whereNull('deleted_at')->first();
        if ($publisher === null || ! PdfText::available()) {
            $this->error($publisher === null ? 'Diese Sammlung gibt es nicht.' : 'Auf diesem Server fehlt das Programm zum Auslesen von PDF (poppler).');

            return self::FAILURE;
        }
        $versions = Fassung::query()->with('act')->where('status', 'current')->whereNull('text_markdown')->whereNull('text_draft')
            ->where(fn ($q) => $q->whereNotNull('storage_reference')->orWhere('file_url', 'like', 'https://%'))
            ->whereHas('act', fn ($q) => $q->where('publisher_id', $publisher->id)->whereNull('deleted_at'))
            ->orderBy('id')->limit(max(1, (int) $this->option('hoechstens')))->get();
        $read = 0;
        foreach ($versions as $version) {
            if ($version->storage_reference === null) {
                Sleep::for(1)->second();   // die Website der Gemeinde nicht belasten
            }
            $pdf = Original::read($version->storage_reference, $version->file_url);
            $result = $pdf === null ? null : PdfText::extractOrRecognize($pdf, 1800);
            $problem = match (true) {
                $pdf === null => 'kein PDF oder nicht erreichbar', $result === null => 'nicht lesbar', $result['scan'] || $result['markdown'] === '' => 'vermutlich ein Scan', default => null,
            };
            if ($problem === null) {
                $version->update(['text_draft' => $result['markdown'], 'page_count' => $result['seiten']]);
                $read++;
            }
            $this->line(($version->act->title ?? '').': '.($problem ?? ($result['erkannt'] ? 'Entwurf erstellt (Scan, mit Texterkennung)' : 'Entwurf erstellt')));
        }
        $this->info("{$read} von {$versions->count()} Texten ausgelesen. Sie sind Entwürfe und warten in der Redaktion auf die Freigabe.");

        return self::SUCCESS;
    }
}
