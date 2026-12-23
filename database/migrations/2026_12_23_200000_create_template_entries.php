<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Mustersystematik (#36, CX5–CX8): Vorschlag für Nummer und Name je Dokument einer Schulgemeinde, Zuordnung an den Erlassen
 * der Gemeinde, dazu die Einträge, die eine Gemeinde nicht hat. Erster Stand: Leitfaden Anhang 2 und Pflichtkatalog.
 */
return new class extends Migration
{
    private const TYPES = ['norm_hierarchy', 'hierarchy_node', 'hierarchy_edge', 'parent_guide_topic', 'mandatory_document', 'legal_basis', 'publication_source'];

    public function up(): void
    {
        Schema::create('template_entries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->text('entry_key')->unique();
            $t->text('number');
            $t->text('title');
            $t->integer('area_number');
            $t->text('area_title');
            $t->text('act_type')->nullable();
            $t->text('document_class')->nullable();
            $t->text('document_key')->nullable();
            $t->text('match_pattern')->nullable();
            $t->text('exclusion_pattern')->nullable();
            $t->text('remark')->nullable();
            $t->integer('position')->default(0);
            $t->text('content_status')->default('draft');
            $t->foreignUuid('content_import_id')->nullable()->constrained('content_imports')->nullOnDelete();
            $t->uuid('reviewed_by_id')->nullable();
            $t->timestampTz('reviewed_at')->nullable();
            $t->timestampTz('published_at')->nullable();
            $t->timestampTz('created_at')->useCurrent();
            $t->uuid('created_by_id')->nullable();
            $t->timestampTz('updated_at')->useCurrent();
            $t->uuid('updated_by_id')->nullable();
            $t->integer('lock_version')->default(1);
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->index('content_import_id');
        });
        DB::statement("ALTER TABLE template_entries ADD CONSTRAINT template_entries_content_status_check CHECK (content_status IN ('draft', 'published', 'archived'))");
        Schema::create('template_exclusions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('publisher_id')->constrained('publishers')->cascadeOnDelete();
            $t->foreignUuid('template_entry_id')->constrained('template_entries')->cascadeOnDelete();
            $t->timestampTz('decided_at')->useCurrent();
            $t->uuid('decided_by_id')->nullable();
            $t->unique(['publisher_id', 'template_entry_id']);
            $t->index('template_entry_id');
        });
        Schema::table('legal_acts', function (Blueprint $t) {
            $t->foreignUuid('template_entry_id')->nullable()->constrained('template_entries')->nullOnDelete();
            $t->index('template_entry_id');
        });
        $this->types([...self::TYPES, 'template_entry']);

        /** @var list<array<string, mixed>> $entries */
        $entries = json_decode((string) file_get_contents(database_path('data/mustersystematik.json')), true, flags: JSON_THROW_ON_ERROR);
        DB::table('template_entries')->insert(array_map(fn (array $e): array => ['id' => (string) Str::uuid7(), 'remark' => null, ...$e, 'content_status' => 'published', 'published_at' => now()], $entries));
    }

    public function down(): void
    {
        DB::table('content_import_items')->where('content_type', 'template_entry')->delete();
        $this->types(self::TYPES);
        Schema::table('legal_acts', fn (Blueprint $t) => $t->dropConstrainedForeignId('template_entry_id'));
        Schema::dropIfExists('template_exclusions');
        Schema::dropIfExists('template_entries');
    }

    /** @param  list<string>  $types */
    private function types(array $types): void
    {
        DB::statement('ALTER TABLE content_import_items DROP CONSTRAINT content_import_items_content_type_check');
        DB::statement("ALTER TABLE content_import_items ADD CONSTRAINT content_import_items_content_type_check CHECK (content_type IN ('".implode("', '", $types)."'))");
    }
};
