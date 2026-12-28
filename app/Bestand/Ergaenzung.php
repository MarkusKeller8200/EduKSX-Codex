<?php

namespace App\Bestand;

use Illuminate\Support\Collection;

/** Pflichtdokumente, die der Prototyp noch nicht kannte (#98, docs/KONZEPT-NUMMERIERUNG.md); Einstufung fachlich zu prüfen. */
final class Ergaenzung
{
    /**
     * @param  Collection<int, string>  $categories  Nummer der Kategorie → ID
     * @return list<array<string, mixed>>
     */
    public static function rows(Collection $categories): array
    {
        return array_map(function (array $document, int $i) use ($categories): array {
            $category = $categories->get($document['category_number']);
            unset($document['category_number']);

            return ['id' => Importer::id('mandatory_documents', $document['document_key']), 'category_id' => $category, 'position' => 100 + $i, 'content_status' => 'published', 'published_at' => now(), ...$document];
        }, $documents = self::documents(), array_keys($documents));
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_column(self::documents(), 'document_key');
    }

    /** @return list<array<string, mixed>> */
    private static function documents(): array
    {
        return json_decode((string) file_get_contents(database_path('data/pflichtkatalog-ergaenzung.json')), true, flags: JSON_THROW_ON_ERROR)['mandatory_documents'];
    }
}
