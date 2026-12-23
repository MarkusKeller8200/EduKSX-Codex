<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Text aus PDF (#35, CX9–CX11): Entwurf bis zur Freigabe durch einen Menschen, danach mit Herkunft im Text der Fassung. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('act_versions', function (Blueprint $t) {
            $t->text('text_origin')->nullable();
            $t->text('text_draft')->nullable();
            $t->uuid('text_approved_by_id')->nullable();
            $t->timestampTz('text_approved_at')->nullable();
        });
        DB::statement("ALTER TABLE act_versions ADD CONSTRAINT act_versions_text_origin_check CHECK (text_origin IN ('publisher', 'generated'))");
        Schema::table('publishers', fn (Blueprint $t) => $t->boolean('text_notice')->default(true));
    }

    public function down(): void
    {
        Schema::table('act_versions', fn (Blueprint $t) => $t->dropColumn(['text_origin', 'text_draft', 'text_approved_by_id', 'text_approved_at']));
        Schema::table('publishers', fn (Blueprint $t) => $t->dropColumn('text_notice'));
    }
};
