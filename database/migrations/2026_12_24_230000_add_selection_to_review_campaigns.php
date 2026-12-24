<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kampagne «Angaben prüfen» für eine Auswahl von Schulträgern (#70); leer = alle. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_review_campaigns', function (Blueprint $t) {
            $t->jsonb('selection')->nullable()->comment('Auswahl – Gemeindearten und Bezirke der angeschriebenen Schulträger, z. B. {"kinds": ["KSG-S"], "districts": []}; leer = alle');
        });
    }

    public function down(): void
    {
        Schema::table('data_review_campaigns', fn (Blueprint $t) => $t->dropColumn('selection'));
    }
};
