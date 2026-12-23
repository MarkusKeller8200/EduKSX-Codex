<?php

use App\Database\PostgresSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Fachtabellen des Codex (#20): SQL aus dem Umsetzungsteil des Prototyps, damit Kommentare und CHECK-Regeln gleich bleiben. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['codex.sql', 'codex-ergaenzungen.sql'] as $file) {
            DB::connection()->getPdo()->exec((string) file_get_contents(database_path("schema/{$file}")));
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS current_act_versions, district_progress');
        $sql = (string) file_get_contents(database_path('schema/codex.sql')).(string) file_get_contents(database_path('schema/codex-ergaenzungen.sql'));
        preg_match_all('/^CREATE TABLE (\w+)/m', $sql, $found);
        $schema = PostgresSchema::name();
        foreach (array_reverse($found[1]) as $table) {
            DB::statement("DROP TABLE IF EXISTS \"{$schema}\".\"{$table}\" CASCADE");
        }
    }
};
