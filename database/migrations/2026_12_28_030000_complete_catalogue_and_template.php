<?php

use App\Bestand\Ergaenzung;
use App\Support\Bereiche;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pflichtkatalog und Mustersystematik führen dieselben 59 Dokumente (#98): 19 Dokumente im Katalog, 5 Einträge im Muster. Was die
 * Redaktion schon erfasst oder geändert hat, bleibt. Bei leerer Datenbank ergänzt der Import des Bestands den Katalog.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $categories = DB::table('mandatory_document_categories')->pluck('id', 'number');
            foreach ($categories->isEmpty() ? [] : Ergaenzung::rows($categories) as $row) {
                DB::table('mandatory_documents')->insertOrIgnore($row);
            }
            ['neu' => $new, 'geaendert' => $changed] = $this->data();
            foreach ($changed as $entry) {
                DB::table('template_entries')->where('entry_key', $entry['entry_key'])->where('title', $entry['title'])->whereNull('exclusion_pattern')
                    ->update(['title' => $entry['new_title'] ?? $entry['title'], 'exclusion_pattern' => $entry['exclusion_pattern'], 'updated_at' => now(), 'lock_version' => DB::raw('lock_version + 1')]);
            }
            foreach ($new as $entry) {
                if (DB::table('template_entries')->where('entry_key', $entry['entry_key'])->exists()) {
                    continue;
                }
                $position = (int) DB::table('template_entries')->where('entry_key', $entry['after'])->value('position') + 1;
                unset($entry['after']);
                DB::table('template_entries')->where('position', '>=', $position)->increment('position');
                DB::table('template_entries')->insert([...$entry, 'id' => (string) Str::uuid7(), 'position' => $position, 'content_status' => 'published', 'published_at' => now()]);
            }
        });
        Bereiche::flush();
    }

    public function down(): void
    {
        ['neu' => $new, 'geaendert' => $changed] = $this->data();
        DB::table('template_entries')->whereIn('entry_key', array_column($new, 'entry_key'))->delete();
        foreach ($changed as $entry) {
            DB::table('template_entries')->where('entry_key', $entry['entry_key'])->where('exclusion_pattern', $entry['exclusion_pattern'])->update(['title' => $entry['title'], 'exclusion_pattern' => null]);
        }
        DB::table('mandatory_documents')->whereIn('document_key', Ergaenzung::keys())->delete();
        Bereiche::flush();
    }

    /** @return array{neu: list<array<string, mixed>>, geaendert: list<array<string, string>>} */
    private function data(): array
    {
        return json_decode((string) file_get_contents(database_path('data/muster-ergaenzung.json')), true, flags: JSON_THROW_ON_ERROR);
    }
};
