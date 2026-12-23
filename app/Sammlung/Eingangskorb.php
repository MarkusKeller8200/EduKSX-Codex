<?php

namespace App\Sammlung;

use App\Bestand\Felder;
use App\Models\Eingang;
use App\Models\Erlass;
use App\Models\Fassung;
use App\Models\Publisher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/** Eingangskorb einer Sammlung: aufnehmen, erkennen, einordnen, zurücknehmen (#34, CX12–CX16). */
final class Eingangskorb
{
    private const MAX_ENTRIES = 300;

    private const MAX_UNPACKED = 300 * 1024 * 1024;

    /** So lange darf ein ZIP dauern */
    private const ZIP_SECONDS = 240;

    public function __construct(private readonly Erlasse $acts) {}

    /**
     * PDF aufnehmen. Doppelte werden verworfen, genau Benanntes wird direkt eingeordnet, der Rest wartet mit Vorschlag.
     *
     * @return array{name: string, ergebnis: string, text: string} ergebnis: doppelt, vorschlag, eingeordnet, publiziert oder abgelehnt
     */
    public function take(Publisher $publisher, string $name, string $content, ?string $markdown, string $source, ?string $userId): array
    {
        $result = fn (string $kind, string $text): array => ['name' => $name, 'ergebnis' => $kind, 'text' => $text];
        if (! str_starts_with($content, '%PDF-')) {
            return $result('abgelehnt', 'Das ist kein PDF. Codex nimmt PDF an, dazu Markdown mit gleichem Namen.');
        }
        if (strlen($content) > Ablage::MAX_KILOBYTES * 1024) {
            return $result('abgelehnt', 'Die Datei ist grösser als 25 MB.');
        }
        if ($markdown !== null && ! mb_check_encoding($markdown, 'UTF-8')) {
            return $result('abgelehnt', 'Die Markdown-Datei dazu ist nicht in UTF-8 gespeichert.');
        }
        $hash = hash('sha256', $content);
        $known = $this->acts->holder($publisher, $hash);
        if ($known !== null) {
            return $result('doppelt', "Genau diese Datei gehört schon zu «{$known}».");
        }
        if (Eingang::query()->where('publisher_id', $publisher->id)->where('file_sha256', $hash)->where('status', 'pending')->exists()) {
            return $result('doppelt', 'Genau diese Datei liegt schon im Eingangskorb.');
        }
        $read = PdfText::extract($content);
        $draft = $read === null || $read['scan'] || $read['markdown'] === '' ? null : $read['markdown'];
        $markdown = $markdown === null ? null : trim(str_replace(["\r\n", "\0"], ["\n", ''], $markdown));
        $found = (new Erkennung($publisher))->detect($name, $markdown ?? $draft);
        $sure = $found['sicher'];
        unset($found['sicher']);
        $file = Ablage::put($content);
        $item = Eingang::query()->create([
            ...$found, 'publisher_id' => $publisher->id, 'file_name' => mb_substr($name, 0, 250), 'file_size' => $file['file_size'], 'file_sha256' => $hash, 'storage_reference' => $file['storage_reference'],
            'source' => $source, 'text_markdown' => $markdown, 'text_draft' => $markdown === null ? $draft : null, 'page_count' => $read['seiten'] ?? null, 'created_by_id' => $userId,
        ]);
        if (! $sure) {
            return $result('vorschlag', $item->legal_act_id !== null ? "Vorschlag: neue Fassung, {$item->reason}." : "Vorschlag: neuer Erlass «{$item->title}». ".ucfirst((string) $item->reason).'.');
        }
        try {
            $this->file($item, false, true, $userId);
        } catch (ValidationException $e) {
            // z. B. ähnlicher Erlass vorhanden: wartet auf die Redaktion, die übrigen Dateien laufen weiter
            return $result('vorschlag', "Noch nicht eingeordnet: {$e->getMessage()}");
        }
        if ($publisher->getAttribute('intake_mode') === 'publish') {
            try {
                $this->publish($item);

                return $result('publiziert', "Direkt eingeordnet und publiziert: {$item->reason}.");
            } catch (ValidationException $e) {
                return $result('eingeordnet', "Direkt eingeordnet, noch nicht publiziert: {$e->getMessage()}");
            }
        }

        return $result('eingeordnet', "Direkt eingeordnet als Entwurf: {$item->reason}.");
    }

    /**
     * ZIP mit PDF und Markdown gleichen Namens. Gelesen wird aus dem Archiv, nichts landet unter fremdem Namen auf der Platte.
     *
     * @return list<array{name: string, ergebnis: string, text: string}>
     */
    public function takeZip(Publisher $publisher, string $path, ?string $userId): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['datei' => 'Das ZIP lässt sich nicht öffnen.']);
        }
        try {
            $files = [];
            $texts = [];
            $out = [];
            $total = 0;
            if ($zip->numFiles > self::MAX_ENTRIES) {
                throw ValidationException::withMessages(['datei' => 'Das ZIP enthält mehr als '.self::MAX_ENTRIES.' Dateien. Bitte aufteilen.']);
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat === false ? '' : (string) $stat['name'];
                if ($stat === false || str_ends_with($name, '/') || str_contains($name, '__MACOSX/') || str_starts_with(basename($name), '.')) {
                    continue;
                }
                $name = basename(str_replace('\\', '/', mb_check_encoding($name, 'UTF-8') ? $name : (string) mb_convert_encoding($name, 'UTF-8', 'CP850')));
                $total += $stat['size'];
                if ($total > self::MAX_UNPACKED) {
                    throw ValidationException::withMessages(['datei' => 'Das ZIP ist entpackt zu gross. Bitte aufteilen.']);
                }
                match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
                    'pdf' => $files[$i] = $name,
                    'md', 'markdown' => $texts[mb_strtolower(Erkennung::baseName($name))] = $i,
                    default => $out[] = ['name' => $name, 'ergebnis' => 'abgelehnt', 'text' => 'Codex nimmt PDF an, dazu Markdown mit gleichem Namen.'],
                };
            }
            $read = fn (int $i, int $max): string => (string) $zip->getFromIndex($i, $max + 1);
            $until = microtime(true) + self::ZIP_SECONDS;
            foreach ($files as $i => $name) {
                if (microtime(true) > $until) {
                    $out[] = ['name' => $name, 'ergebnis' => 'abgelehnt', 'text' => 'Das ZIP braucht zu lange. Bitte diese Datei nochmals hochladen.'];

                    continue;
                }
                $text = $texts[mb_strtolower(Erkennung::baseName($name))] ?? null;
                $out[] = $this->take($publisher, $name, $read($i, Ablage::MAX_KILOBYTES * 1024), $text === null ? null : $read($text, 2 * 1024 * 1024), 'zip', $userId);
            }

            return $out;
        } finally {
            $zip->close();
        }
    }

    /** Einordnen nach den Angaben im Eingang: neue Fassung des genannten Erlasses oder neuer Erlass, immer als Entwurf. */
    public function file(Eingang $item, bool $similarAccepted, bool $auto, ?string $userId): void
    {
        DB::transaction(function () use ($item, $similarAccepted, $auto, $userId): void {
            $item = Eingang::query()->lockForUpdate()->findOrFail($item->id);
            if ($item->status !== 'pending') {
                throw ValidationException::withMessages(['eingang' => 'Dieses Dokument ist schon eingeordnet.']);
            }
            $publisher = Publisher::query()->findOrFail($item->publisher_id);
            $version = [
                'file_type' => 'PDF', 'file_size' => $item->file_size, 'file_sha256' => trim($item->file_sha256), 'storage_reference' => $item->storage_reference, 'page_count' => $item->page_count,
                'label' => 'Stand '.($item->valid_from !== null ? Felder::displayDate($item->valid_from) : now()->format('d.m.Y')), 'valid_from' => $item->valid_from,
                'date_origin' => $item->valid_from !== null ? 'Redaktion' : null, 'text_markdown' => $item->text_markdown, 'text_origin' => $item->text_markdown === null ? null : 'publisher', 'text_draft' => $item->text_draft,
            ];
            $act = $item->legal_act_id === null ? null : Erlass::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->find($item->legal_act_id);
            $new = $act === null;
            if ($act === null) {
                if ($item->section_id === null) {
                    throw ValidationException::withMessages(['section_id' => 'Bitte eine Rubrik wählen.']);
                }
                $act = $this->acts->create($publisher, ['title' => $item->title, 'order_number' => $item->order_number, 'section_id' => $item->section_id, 'act_type' => $item->act_type, 'document_class' => $item->document_class,
                    'issuer' => $item->issuer, 'template_entry_id' => $item->template_entry_id], $version, false, $similarAccepted, $userId);
                $created = Fassung::query()->where('legal_act_id', $act->id)->firstOrFail();
            } else {
                $created = $this->acts->addVersion($publisher, $act, $version, false);
            }
            $item->update(['status' => 'filed', 'auto_filed' => $auto, 'legal_act_id' => $act->id, 'act_version_id' => $created->id, 'undo' => ['new_act' => $new, 'previous' => []], 'decided_at' => now(), 'decided_by_id' => $userId]);
        });
        $item->refresh();
    }

    /** Eingeordnete Fassung publizieren; merkt sich, was dadurch ersetzt wird. */
    public function publish(Eingang $item): void
    {
        DB::transaction(function () use ($item): void {
            $version = Fassung::query()->findOrFail($item->act_version_id);
            $previous = Fassung::query()->where('legal_act_id', $version->legal_act_id)->where('status', 'current')->get(['id', 'valid_until'])
                ->map(fn (Fassung $f): array => ['id' => $f->id, 'valid_until' => $f->valid_until])->values()->all();
            $this->acts->publish($version);
            $item->update(['undo' => ['new_act' => $item->undo['new_act'] ?? false, 'previous' => $previous]]);
        });
    }

    /** Einordnung zurücknehmen (CX16): Die Fassung verschwindet, die ersetzte gilt wieder, das Dokument liegt wieder im Eingangskorb. */
    public function undo(Eingang $item, ?string $userId): void
    {
        DB::transaction(function () use ($item, $userId): void {
            $version = $item->status === 'filed' && $item->act_version_id !== null ? Fassung::query()->lockForUpdate()->find($item->act_version_id) : null;
            if ($version === null) {
                throw ValidationException::withMessages(['eingang' => 'Diese Einordnung lässt sich nicht mehr zurücknehmen.']);
            }
            if ($version->status === 'superseded' || $version->status === 'repealed') {
                throw ValidationException::withMessages(['eingang' => 'Seither gibt es eine neuere Fassung oder der Erlass ist aufgehoben.']);
            }
            $others = Fassung::query()->where('legal_act_id', $version->legal_act_id)->whereKeyNot($version->id)->exists();
            $new = ($item->undo['new_act'] ?? false) && ! $others;
            $previous = $version->status === 'current' ? ($item->undo['previous'] ?? []) : [];
            $item->update(['status' => 'pending', 'auto_filed' => false, 'reason' => 'zurückgenommen, bitte prüfen', 'act_version_id' => null, 'decided_at' => null, 'decided_by_id' => null,
                'legal_act_id' => $new ? null : $version->legal_act_id, 'undo' => null]);
            foreach ($previous as $old) {
                Fassung::query()->whereKey($old['id'])->where('status', 'superseded')->first()?->update(['status' => 'current', 'valid_until' => $old['valid_until']]);
            }
            $act = Erlass::query()->findOrFail($version->legal_act_id);
            $version->delete();
            if ($new) {
                $act->update(['deleted_at' => now(), 'deleted_by_id' => $userId]);
            }
        });
    }

    /** Aus dem Eingangskorb entfernen, mit der Datei, wenn sie sonst nirgends gebraucht wird. */
    public function discard(Eingang $item): void
    {
        if ($item->status !== 'pending') {
            throw ValidationException::withMessages(['eingang' => 'Eingeordnete Dokumente werden zurückgenommen, nicht verworfen.']);
        }
        $reference = $item->storage_reference;
        $item->delete();
        if (! Fassung::query()->where('storage_reference', $reference)->exists() && ! Eingang::query()->where('storage_reference', $reference)->exists()) {
            Storage::disk(Ablage::DISK)->delete($reference);
        }
    }
}
