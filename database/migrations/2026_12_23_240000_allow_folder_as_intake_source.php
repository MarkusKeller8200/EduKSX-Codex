<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Eingangskorb: Aufnahme aus einem überwachten Ordner (#52) */
return new class extends Migration
{
    public function up(): void
    {
        $this->sources("'upload', 'zip', 'folder'");
    }

    public function down(): void
    {
        DB::table('intake_documents')->where('source', 'folder')->update(['source' => 'upload']);
        $this->sources("'upload', 'zip'");
    }

    private function sources(string $list): void
    {
        DB::statement('ALTER TABLE intake_documents DROP CONSTRAINT intake_documents_source_check');
        DB::statement("ALTER TABLE intake_documents ADD CONSTRAINT intake_documents_source_check CHECK (source IN ({$list}))");
    }
};
