<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Welche Rechtsänderung welcher Organisation schon gemeldet ist (#37); hält jede Meldung einmalig. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('change_notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('difference_id')->constrained('act_version_differences')->cascadeOnDelete();
            $t->foreignUuid('publisher_id')->constrained('publishers')->cascadeOnDelete();
            $t->char('recipient_hash', 64);
            $t->timestampTz('notified_at')->useCurrent();
            $t->unique(['difference_id', 'publisher_id', 'recipient_hash']);
            $t->index('publisher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('change_notifications');
    }
};
