<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Eigener Zugang je Konto zu einem KI-Anbieter (#54); der Schlüssel liegt verschlüsselt. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_accesses', function (Blueprint $t) {
            $t->foreignUuid('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $t->text('provider');
            $t->text('product_id')->nullable();
            $t->text('model');
            $t->text('api_key');
            $t->timestampTz('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_accesses');
    }
};
