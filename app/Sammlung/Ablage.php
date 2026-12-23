<?php

namespace App\Sammlung;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Hochgeladene PDF (CX9), benannt nach ihrer Prüfsumme und ausserhalb des Webordners. Ausgeliefert werden sie nur für
 * publizierte Fassungen (VorschauController).
 */
final class Ablage
{
    public const DISK = 'erlasse';

    public const MAX_KILOBYTES = 25 * 1024;

    /** @return array{file_type: string, file_size: int, file_sha256: string, storage_reference: string} */
    public static function store(UploadedFile $file): array
    {
        $path = (string) $file->getRealPath();
        if (file_get_contents($path, length: 5) !== '%PDF-') {
            throw ValidationException::withMessages(['datei' => 'Die Datei ist kein PDF.']);
        }
        $hash = (string) hash_file('sha256', $path);
        $name = substr($hash, 0, 2)."/{$hash}.pdf";
        if (! Storage::disk(self::DISK)->exists($name)) {
            Storage::disk(self::DISK)->putFileAs(dirname($name), $file, basename($name));
        }

        return ['file_type' => 'PDF', 'file_size' => (int) $file->getSize(), 'file_sha256' => $hash, 'storage_reference' => $name];
    }

    public static function read(string $reference): ?string
    {
        return Storage::disk(self::DISK)->get($reference);
    }
}
