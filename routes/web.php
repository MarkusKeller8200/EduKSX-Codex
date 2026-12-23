<?php

use App\Http\Controllers\CspReportController;
use App\Http\Controllers\DatenController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\NachbauController;
use App\Http\Controllers\PruefstandController;
use App\Http\Controllers\SeitenController;
use App\Http\Controllers\VorschauController;
use Illuminate\Support\Facades\Route;

// Rechtssammlung: öffentlich lesbar (CX2)
Route::controller(SeitenController::class)->group(function (): void {
    Route::get('/', 'uebersicht')->name('start');
    Route::get('/vergleich', 'vergleich')->name('vergleich');
    Route::get('/herkunft', 'herkunft')->name('herkunft');
    Route::get('/rechtsgrundlagen', 'rechtsgrundlagen')->name('rechtsgrundlagen');
    Route::get('/hierarchie/{thema?}/{org?}', 'hierarchie')->name('hierarchie');
    Route::get('/texte', 'texte')->name('texte');
    Route::get('/text/{ls}/{nachtrag?}', 'text')->name('text');
    Route::get('/aenderungen/{org?}/{monate?}', 'aenderungen')->whereIn('monate', ['0', '6', '12', '24'])->name('aenderungen');
    Route::get('/praxis/{org?}', 'praxis')->name('praxis');
    Route::get('/wegweiser/{org?}', 'wegweiser')->name('wegweiser');
    Route::get('/abgleich', 'abgleich')->name('abgleich');
    Route::get('/gemeinden', 'gemeinden')->name('gemeinden');
    Route::get('/bezirk/{bezirk}', 'bezirk')->name('bezirk');
    Route::get('/gemeinde/{bezirk}/{name}', 'gemeinde')->name('gemeinde');
    Route::get('/schulgemeinden', 'schulgemeinden')->name('schulgemeinden');
    Route::get('/sg/{name}', 'schulgemeinde')->name('schulgemeinde');
    Route::get('/org/{org}/{pfad?}', 'organisation')->name('organisation');
    Route::get('/standorte/{filter?}', 'standorte')->name('standorte');
    Route::get('/schultraeger/{auswahl?}/{stufe?}', 'schultraeger')->name('schultraeger');
    Route::get('/matrix/{auswahl?}', 'matrix')->name('matrix');
    Route::get('/pflicht/{org?}', 'pflicht')->name('pflicht');
    Route::get('/grundlagen', 'grundlagen')->name('grundlagen');
});

// Informationen und Unterlagen (Fusszeile)
Route::controller(InfoController::class)->group(function (): void {
    Route::get('/hilfe', 'hilfe')->name('hilfe');
    Route::get('/ki-hinweise', 'kiHinweise')->name('ki-hinweise');
    Route::get('/rechtliches', 'rechtliches')->name('rechtliches');
    Route::get('/datenschutz', 'datenschutz')->name('datenschutz');
    Route::get('/impressum', 'impressum')->name('impressum');
    Route::get('/versionen', 'versionen')->name('versionen');
    Route::get('/sitemap', 'sitemap')->name('sitemap');
    Route::get('/entwickler', 'entwickler')->name('entwickler');
    Route::get('/entwickler/datenmodell.sql', 'schema')->name('entwickler.schema');
});
Route::view('/api/docs', 'api-docs')->name('api.docs');

Route::controller(DatenController::class)->group(function (): void {
    Route::get('/daten/text/{ls}/{nachtrag}', 'text')->name('daten.text');
    Route::get('/daten/{bereich}', 'slice')->name('daten.bereich');
    Route::get('/texte/{ls}/{nachtrag}.md', 'markdown')->name('texte.markdown');
});

// Nachbau der Gemeinde-Websites und Vorschau der verlinkten PDF
Route::get('/demo/{org}', [NachbauController::class, 'show'])->name('nachbau');
Route::get('/demo/{org}/iframe', [NachbauController::class, 'iframe'])->name('nachbau.iframe');
Route::get('/vorschau/{dokument}', VorschauController::class)->middleware('throttle:pdf')->name('vorschau');

// Kleine Angaben der Redaktion direkt in den Ansichten; der Controller prüft das Recht je Organisation
Route::controller(PruefstandController::class)->prefix('redaktion')->middleware(['auth', 'can:content.edit'])->name('redaktion.')->group(function (): void {
    Route::put('/relevanz/{org}/{eintrag}', 'relevance')->name('relevanz');
    Route::put('/pruefliste/{org}', 'review')->name('pruefliste');
    Route::put('/empfaenger/{org}/{rolle}', 'recipient')->name('empfaenger');
});

Route::post('/csp-bericht', CspReportController::class)->middleware('throttle:csp-bericht')->name('csp-bericht');
