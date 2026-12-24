<?php

namespace App\Models;

/**
 * Eintrag der Mustersystematik aus «template_entries», geändert nur über die Freigabe (App\Pflege\Freigabe).
 *
 * @property string $id
 * @property string|null $number
 * @property string $title
 */
class Mustereintrag extends Inhalt
{
    protected $table = 'template_entries';
}
