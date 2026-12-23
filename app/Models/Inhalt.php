<?php

namespace App\Models;

use App\Support\Bereiche;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Gemeinsame Grundlage der redaktionellen Inhalte: UUID, Historie (data_changes) und Neuaufbau der Anzeige. */
abstract class Inhalt extends Model
{
    use HasUuids, RecordsDataChanges;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(fn () => Bereiche::flush());
        static::deleted(fn () => Bereiche::flush());
    }
}
