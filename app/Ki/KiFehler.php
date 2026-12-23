<?php

namespace App\Ki;

use RuntimeException;

/** Meldung, die so an die fragende Person geht; ohne Angaben aus der Antwort des Anbieters */
final class KiFehler extends RuntimeException {}
