<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Mustersystematik mit dreistelligen Nummern (#66, CX21, docs/KONZEPT-NUMMERIERUNG.md): Führungsdokumente ohne Nummer, 14 neue
 * Einträge. Schlüssel und Zuordnungen der Gemeinden bleiben; Einträge, die die Redaktion schon geändert hat, bleiben unberührt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('template_entries', fn (Blueprint $t) => $t->text('number')->nullable()->change());
        DB::transaction(function (): void {
            foreach ($this->entries() as $entry) {
                $previous = $entry['previous_number'];
                unset($entry['previous_number']);
                if ($previous === null) {
                    DB::table('template_entries')->insertOrIgnore([...$entry, 'id' => (string) Str::uuid7(), 'content_status' => 'published', 'published_at' => now()]);
                } else {
                    DB::table('template_entries')->where('entry_key', $entry['entry_key'])->where('number', $previous)->where('lock_version', 1)
                        ->update([...$entry, 'lock_version' => 2, 'updated_at' => now()]);
                }
            }
        });
    }

    public function down(): void
    {
        /** @var list<array<string, mixed>> $before */
        $before = json_decode((string) file_get_contents(database_path('data/mustersystematik.json')), true, flags: JSON_THROW_ON_ERROR);
        DB::table('template_entries')->whereIn('entry_key', array_column(array_filter($this->entries(), fn (array $e): bool => $e['previous_number'] === null), 'entry_key'))->delete();
        foreach ($before as $entry) {
            DB::table('template_entries')->where('entry_key', $entry['entry_key'])->update(['remark' => null, 'exclusion_pattern' => null, ...$entry, 'lock_version' => 1]);
        }
        DB::table('template_entries')->whereNull('number')->update(['number' => '']);
        Schema::table('template_entries', fn (Blueprint $t) => $t->text('number')->nullable(false)->change());
    }

    /** @return list<array<string, mixed>> */
    private function entries(): array
    {
        return json_decode((string) file_get_contents(database_path('data/mustersystematik-dreistellig.json')), true, flags: JSON_THROW_ON_ERROR);
    }
};
