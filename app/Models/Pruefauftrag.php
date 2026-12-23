<?php

namespace App\Models;

/** Prüfauftrag nach einer Rechtsänderung (Prüfliste). */
class Pruefauftrag extends Inhalt
{
    protected $table = 'change_review_items';

    protected $casts = ['checked_at' => 'datetime'];
}
