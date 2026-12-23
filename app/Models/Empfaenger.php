<?php

namespace App\Models;

/** Empfänger der Mitteilungen bei Rechtsänderungen. */
class Empfaenger extends Inhalt
{
    protected $table = 'change_notification_recipients';
}
