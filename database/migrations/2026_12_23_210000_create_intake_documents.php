<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Eingangskorb je Sammlung (#34, CX12–CX16): eingelieferte Dokumente mit Vorschlag, bis ein Mensch oder die Nomenklatur entscheidet. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intake_documents', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('publisher_id')->constrained('publishers')->cascadeOnDelete();
            $t->text('file_name');
            $t->bigInteger('file_size');
            $t->char('file_sha256', 64);
            $t->text('storage_reference');
            $t->text('source')->default('upload');
            $t->text('status')->default('pending');
            $t->boolean('auto_filed')->default(false);
            $t->text('reason')->nullable();
            $t->text('title');
            $t->text('order_number')->nullable();
            $t->foreignUuid('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $t->text('act_type');
            $t->text('document_class');
            $t->date('valid_from')->nullable();
            $t->date('resolved_on')->nullable();
            $t->text('issuer')->nullable();
            $t->foreignUuid('template_entry_id')->nullable()->constrained('template_entries')->nullOnDelete();
            $t->foreignUuid('legal_act_id')->nullable()->constrained('legal_acts')->nullOnDelete();
            $t->foreignUuid('act_version_id')->nullable()->constrained('act_versions')->nullOnDelete();
            $t->text('text_markdown')->nullable();
            $t->text('text_draft')->nullable();
            $t->integer('page_count')->nullable();
            $t->jsonb('undo')->nullable();
            $t->timestampTz('created_at')->useCurrent();
            $t->uuid('created_by_id')->nullable();
            $t->timestampTz('updated_at')->useCurrent();
            $t->timestampTz('decided_at')->nullable();
            $t->uuid('decided_by_id')->nullable();
            $t->index(['publisher_id', 'status']);
            $t->index('section_id');
            $t->index('template_entry_id');
            $t->index('legal_act_id');
            $t->index('act_version_id');
        });
        DB::statement("ALTER TABLE intake_documents ADD CONSTRAINT intake_documents_status_check CHECK (status IN ('pending', 'filed'))");
        DB::statement("ALTER TABLE intake_documents ADD CONSTRAINT intake_documents_source_check CHECK (source IN ('upload', 'zip'))");
        Schema::table('publishers', fn (Blueprint $t) => $t->text('intake_mode')->default('file'));
        DB::statement("ALTER TABLE publishers ADD CONSTRAINT publishers_intake_mode_check CHECK (intake_mode IN ('file', 'publish'))");
    }

    public function down(): void
    {
        Schema::table('publishers', fn (Blueprint $t) => $t->dropColumn('intake_mode'));
        Schema::dropIfExists('intake_documents');
    }
};
