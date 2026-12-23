<?php

namespace App\Models;

/**
 * Rubrik einer Rechtssammlung.
 *
 * @property string $id
 * @property string $publisher_id
 * @property string|null $parent_id
 * @property string $title
 * @property int $position
 */
class Rubrik extends Inhalt
{
    protected $table = 'sections';
}
