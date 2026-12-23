<?php

use App\Nachfuehrung\Nachfuehrung;
use Illuminate\Support\Facades\Schedule;

// Geplante Aufgaben; im Betrieb ausgeführt vom Dienst «zeitplan» (docker/compose.yaml). Zeiten in der Schweiz.
Schedule::command('codex:eingang')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('codex:loeschfristen')->timezone('Europe/Zurich')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('codex:nachfuehren --geplant')->timezone('Europe/Zurich')->weeklyOn(1, '04:30')->withoutOverlapping();
Schedule::command('codex:mitteilungen')->timezone('Europe/Zurich')->weekdays()->at('07:10')->withoutOverlapping();
Schedule::call(Nachfuehrung::rollOver(...))->name('codex:geltung')->timezone('Europe/Zurich')->dailyAt('00:05')->withoutOverlapping();
