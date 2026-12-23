<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Redaktion je Herausgeber (#30): Konten mit der Rolle «editor» pflegen nur die zugeteilten Sammlungen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publisher_editors', function (Blueprint $t) {
            $t->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignUuid('publisher_id')->constrained('publishers')->cascadeOnDelete();
            $t->timestampTz('created_at')->useCurrent();
            $t->primary(['user_id', 'publisher_id']);
            $t->index('publisher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publisher_editors');
    }
};
