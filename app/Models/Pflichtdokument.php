<?php

namespace App\Models;

/** Redaktioneller Inhalt aus «mandatory_documents», geändert nur über die Freigabe (App\Pflege\Freigabe). */
class Pflichtdokument extends Inhalt
{
    protected $table = 'mandatory_documents';
}
