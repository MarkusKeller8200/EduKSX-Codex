<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Index für die Suche nach Wortteilen im Text («beiträge» in «Elternbeiträge», CDX-NF-04).
 * Darf der Datenbankbenutzer keine Erweiterung anlegen, bleibt die Suche richtig, nur ohne diesen Index.
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            DB::transaction(function (): void {
                DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
                DB::statement('CREATE INDEX act_versions_text_markdown_trigram_index ON act_versions USING gin (text_markdown gin_trgm_ops)');
            });
        } catch (QueryException $e) {
            report($e);
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS act_versions_text_markdown_trigram_index');
    }
};
