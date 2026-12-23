<?php

namespace App\Models;

/**
 * Von Hand oder mit dem Bestand zugeordnete Zelle der Struktur-Matrix.
 *
 * @property string $id
 * @property string $assignment
 * @property string $status
 */
class Matrixzelle extends Inhalt
{
    public $timestamps = false;

    protected $table = 'matrix_cells';
}
