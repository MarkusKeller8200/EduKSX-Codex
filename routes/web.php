<?php

use App\Http\Controllers\Admin\AdministrationController;
use App\Http\Controllers\Admin\DienstkontenController;
use App\Http\Controllers\Admin\KontenController;
use App\Http\Controllers\AngabenController;
use App\Http\Controllers\Auth\AnmeldungController;
use App\Http\Controllers\Auth\KontoController;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Auth\PasswortController;
use App\Http\Controllers\CspReportController;
use App\Http\Controllers\DatenController;
use App\Http\Controllers\DokumentController;
use App\Http\Controllers\EinbettungController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\KiController;
use App\Http\Controllers\NachbauController;
use App\Http\Controllers\PruefstandController;
use App\Http\Controllers\Redaktion\EingangController;
use App\Http\Controllers\Redaktion\ImportController;
use App\Http\Controllers\Redaktion\InhalteController;
use App\Http\Controllers\Redaktion\KampagnenController;
use App\Http\Controllers\Redaktion\MatrixController;
use App\Http\Controllers\Redaktion\MusterController;
use App\Http\Controllers\Redaktion\NachfuehrungController;
use App\Http\Controllers\Redaktion\SammlungController;
use App\Http\Controllers\Redaktion\StartController;
use App\Http\Controllers\Redaktion\TextController;
use App\Http\Controllers\Redaktion\VorschlagController;
use App\Http\Controllers\SeitenController;
use App\Http\Controllers\SucheController;
use App\Http\Controllers\VorschauController;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoStoreWhenAuthenticated;
use EduKSX\Core\Http\Middleware\SessionTimeout;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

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
    Route::get('/muster', 'muster')->name('muster');
});

Route::get('/suche', SucheController::class)->middleware('throttle:suche')->name('suche');

// Fragen mit eigenem Schlüssel bei einem KI-Anbieter (#54)
Route::controller(KiController::class)->prefix('ki')->group(function (): void {
    Route::get('/', 'show')->name('ki');
    Route::post('/fragen', 'ask')->middleware('throttle:ki')->name('ki.fragen');
    Route::post('/schluessel', 'store')->middleware('throttle:ki-schluessel')->name('ki.schluessel');
    Route::delete('/schluessel', 'destroy')->name('ki.schluessel.entfernen');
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
Route::get('/dokument/{dokument}/{fassung}.md', [DokumentController::class, 'markdown'])->whereUuid('fassung')->name('dokument.markdown');
Route::get('/dokument/{dokument}/{fassung?}', [DokumentController::class, 'show'])->whereUuid('fassung')->name('dokument');
Route::get('/demo/{org}', [NachbauController::class, 'show'])->name('nachbau');
Route::get('/demo/{org}/iframe', [NachbauController::class, 'iframe'])->name('nachbau.iframe');
Route::get('/vorschau/{dokument}', VorschauController::class)->middleware('throttle:pdf')->name('vorschau');

// Anmeldung und eigenes Konto (CX2): keine Selbstregistrierung
Route::middleware(['guest', 'throttle:anmeldung'])->group(function (): void {
    Route::controller(AnmeldungController::class)->group(function (): void {
        Route::get('/anmelden', 'create')->name('login')->withoutMiddleware('throttle:anmeldung');
        Route::post('/anmelden', 'store')->name('anmelden');
        Route::get('/anmelden/code', 'code')->name('anmelden.code')->withoutMiddleware('throttle:anmeldung');
        Route::post('/anmelden/code', 'verify')->name('anmelden.pruefen');
    });
    Route::controller(PasskeyController::class)->group(function (): void {
        Route::post('/anmelden/passkey/optionen', 'loginOptions')->block()->name('anmelden.passkey.optionen');
        Route::post('/anmelden/passkey', 'login')->block()->name('anmelden.passkey');
    });
    Route::controller(PasswortController::class)->group(function (): void {
        Route::get('/passwort-vergessen', 'request')->name('passwort.vergessen');
        Route::post('/passwort-vergessen', 'send')->name('passwort.senden');
    });
});
// Einladung und neues Passwort gehen auch, wenn im selben Browser jemand angemeldet ist
Route::controller(PasswortController::class)->middleware('throttle:anmeldung')->group(function (): void {
    Route::get('/passwort-setzen/{token}', 'edit')->name('passwort.setzen');
    Route::post('/passwort-setzen', 'update')->name('passwort.speichern');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/abmelden', [AnmeldungController::class, 'destroy'])->name('abmelden');
    Route::controller(KontoController::class)->prefix('konto')->group(function (): void {
        Route::get('/', 'show')->name('konto');
        Route::put('/', 'update')->name('konto.speichern');
        Route::get('/meine-daten', 'data')->name('konto.daten');
        Route::put('/passwort', 'password')->name('konto.passwort');
        Route::get('/zwei-faktor', 'secondFactor')->name('konto.zwei-faktor');
        Route::post('/zwei-faktor', 'confirmSecondFactor')->name('konto.zwei-faktor.bestaetigen');
        Route::post('/zwei-faktor/codes', 'renewCodes')->name('konto.zwei-faktor.codes');
    });
    Route::controller(PasskeyController::class)->prefix('konto/passkeys')->middleware('eduksx.step-up')->group(function (): void {
        Route::get('/bestaetigen', 'confirmed')->name('konto.passkeys.bestaetigen');
        Route::post('/optionen', 'options')->block()->name('konto.passkeys.optionen');
        Route::post('/', 'store')->block()->name('konto.passkeys.anlegen');
        Route::delete('/{id}', 'destroy')->whereUuid('id')->name('konto.passkeys.entfernen');
    });
});

// Administration (MV1): Recht, zweiter Faktor und für heikle Schritte eine frische Bestätigung
Route::prefix('admin')->middleware(['auth', 'zweiter-faktor', 'can:administration.access'])->group(function (): void {
    Route::controller(AdministrationController::class)->group(function (): void {
        Route::get('/', 'index')->name('admin');
        Route::get('/protokoll', 'log')->name('admin.protokoll');
        Route::get('/betrieb', 'operations')->name('admin.betrieb');
    });
    Route::get('/konten', [KontenController::class, 'index'])->name('admin.konten');
    Route::get('/dienstkonten', [DienstkontenController::class, 'index'])->name('admin.dienstkonten');
    Route::middleware('eduksx.step-up')->group(function (): void {
        Route::put('/betrieb', [AdministrationController::class, 'saveOperations'])->name('admin.betrieb.speichern');
        Route::controller(KontenController::class)->prefix('konten')->group(function (): void {
            Route::post('/', 'store')->name('admin.konten.anlegen');
            Route::put('/{user}', 'update')->name('admin.konten.speichern');
            Route::get('/{user}/daten', 'data')->name('admin.konten.daten');
            Route::post('/{user}/einladung', 'invite')->name('admin.konten.einladen');
            Route::delete('/{user}/zwei-faktor', 'resetSecondFactor')->name('admin.konten.zwei-faktor');
        });
        Route::controller(DienstkontenController::class)->prefix('dienstkonten')->group(function (): void {
            Route::post('/', 'store')->name('admin.dienstkonten.anlegen');
            Route::put('/{account}', 'status')->name('admin.dienstkonten.status');
            Route::post('/{account}/schluessel', 'token')->name('admin.dienstkonten.schluessel');
            Route::delete('/schluessel/{token}', 'revoke')->name('admin.dienstkonten.widerrufen');
        });
    });
});

$ohneSitzung = [StartSession::class, ShareErrorsFromSession::class, AddQueuedCookiesToResponse::class, EncryptCookies::class, PreventRequestForgery::class, SessionTimeout::class, EnsureAccountActive::class, HandleInertiaRequests::class, NoStoreWhenAuthenticated::class];

// Laufende Version: Die Abfrage offener Seiten verlängert keine Sitzung
Route::get('/version.json', [InfoController::class, 'version'])->withoutMiddleware($ohneSitzung)->name('version');

// Einbettung auf fremden Websites (CX3): ohne Sitzung und Cookies
Route::controller(EinbettungController::class)->prefix('embed')->withoutMiddleware($ohneSitzung)->group(function (): void {
    Route::get('/v1/codex.js', 'component')->name('einbettung.baustein');
    Route::get('/v1/rahmen.js', 'frameScript')->name('einbettung.rahmen');
    Route::get('/{org}', 'show')->name('einbettung');
});

// Angaben prüfen mit einmaligem PIN (CDX-F-40)
Route::controller(AngabenController::class)->prefix('angaben-pruefen')->group(function (): void {
    Route::get('/', 'show')->name('angaben');
    Route::post('/pin', 'redeem')->middleware('throttle:pin')->name('angaben.pin');
    Route::post('/', 'submit')->middleware('throttle:pin')->name('angaben.einreichen');
    Route::delete('/', 'leave')->name('angaben.verlassen');
});

// Redaktion: eigene Sammlung (Recht je Organisation im Controller), gemeinsame Inhalte nur ohne Zuteilung
Route::prefix('redaktion')->middleware(['auth', 'zweiter-faktor', 'can:content.edit'])->name('redaktion.')->group(function (): void {
    Route::get('/', StartController::class)->name('start');
    Route::controller(SammlungController::class)->group(function (): void {
        Route::post('/sammlungen', 'create')->name('sammlung.anlegen');
        Route::prefix('sammlungen/{org}')->whereUuid(['id', 'version'])->group(function (): void {
            Route::get('/', 'show')->name('sammlung');
            Route::put('/css', 'css')->name('css');
            Route::post('/rubriken', 'storeSection')->name('rubrik.anlegen');
            Route::put('/rubriken/{id}', 'updateSection')->name('rubrik.speichern');
            Route::put('/rubriken/{id}/reihenfolge', 'moveSection')->name('rubrik.verschieben');
            Route::delete('/rubriken/{id}', 'destroySection')->name('rubrik.loeschen');
            Route::post('/erlasse', 'storeAct')->name('erlass.anlegen');
            Route::put('/erlasse/{id}', 'updateAct')->name('erlass.speichern');
            Route::delete('/erlasse/{id}', 'destroyAct')->name('erlass.loeschen');
            Route::put('/erlasse/{id}/aufheben', 'repeal')->name('erlass.aufheben');
            Route::post('/erlasse/{id}/fassungen', 'storeVersion')->name('fassung.anlegen');
            Route::put('/erlasse/{id}/fassungen/{version}/publizieren', 'publish')->name('fassung.publizieren');
            Route::delete('/erlasse/{id}/fassungen/{version}', 'destroyVersion')->name('fassung.loeschen');
        });
    });
    Route::controller(EingangController::class)->prefix('sammlungen/{org}/eingang')->whereUuid('id')->group(function (): void {
        Route::get('/', 'show')->name('eingang');
        Route::post('/', 'store')->name('eingang.aufnehmen');
        Route::put('/einstellung', 'settings')->name('eingang.einstellung');
        Route::put('/freigeben', 'publishAll')->name('eingang.freigeben');
        Route::put('/{id}', 'file')->name('eingang.einordnen');
        Route::put('/{id}/publizieren', 'publish')->name('eingang.publizieren');
        Route::put('/{id}/zuruecknehmen', 'undo')->name('eingang.zuruecknehmen');
        Route::delete('/{id}', 'destroy')->name('eingang.verwerfen');
        Route::get('/{id}/pdf', 'pdf')->name('eingang.pdf');
    });
    Route::post('/hierarchien/{thema}/vorschlaege', VorschlagController::class)->middleware('can:shared_content.edit')->name('hierarchien.vorschlaege');
    Route::controller(NachfuehrungController::class)->prefix('nachfuehrung')->middleware('can:shared_content.edit')->whereUuid('id')->group(function (): void {
        Route::get('/', 'index')->name('nachfuehrung');
        Route::get('/{id}', 'show')->name('nachfuehrung.fassung');
        Route::put('/{id}', 'accept')->name('nachfuehrung.freigeben');
        Route::delete('/{id}', 'reject')->name('nachfuehrung.ablehnen');
    });
    Route::controller(MatrixController::class)->prefix('matrix/{org}/{zeile}')->group(function (): void {
        Route::get('/', 'show')->name('matrix.zelle');
        Route::put('/', 'update')->name('matrix.zuordnen');
        Route::delete('/', 'destroy')->name('matrix.automatisch');
    });
    Route::controller(MusterController::class)->prefix('sammlungen/{org}/muster')->whereUuid('entry')->group(function (): void {
        Route::get('/', 'show')->name('muster');
        Route::post('/vorschlaege', 'assignAll')->name('muster.vorschlaege');
        Route::put('/{entry}', 'assign')->name('muster.zuordnen');
        Route::put('/{entry}/fehlt', 'exclude')->name('muster.fehlt');
        Route::delete('/{entry}', 'reopen')->name('muster.oeffnen');
    });
    Route::controller(TextController::class)->prefix('sammlungen/{org}/erlasse/{id}/fassungen/{version}/text')->whereUuid(['id', 'version'])->group(function (): void {
        Route::get('/', 'show')->name('text');
        Route::post('/', 'extract')->name('text.erstellen');
        Route::put('/', 'save')->name('text.speichern');
        Route::delete('/', 'destroy')->name('text.loeschen');
    });
    Route::middleware('can:shared_content.edit')->group(function (): void {
        Route::controller(ImportController::class)->prefix('importe')->whereUuid('id')->group(function (): void {
            Route::get('/', 'index')->name('importe');
            Route::post('/', 'store')->name('importe.pruefen');
            Route::get('/{id}', 'show')->name('import');
            Route::post('/{id}/uebernehmen', 'apply')->name('import.uebernehmen');
            Route::post('/{id}/entscheid', 'decide')->name('import.entscheiden');
        });
        Route::controller(InhalteController::class)->prefix('inhalte/{liste}')->group(function (): void {
            Route::get('/', 'index')->name('inhalte');
            Route::get('/eintrag', 'edit')->name('inhalt');
            Route::post('/eintrag', 'save')->name('inhalt.speichern');
            Route::delete('/eintrag', 'destroy')->name('inhalt.loeschen');
        });
        Route::controller(KampagnenController::class)->prefix('angaben')->whereUuid(['campaign', 'invitation', 'correction'])->group(function (): void {
            Route::get('/', 'index')->name('angaben');
            Route::post('/', 'store')->name('angaben.anlegen');
            Route::put('/korrekturen/{correction}', 'decide')->name('angaben.entscheiden');
            Route::get('/{campaign}/versandliste.csv', 'export')->name('angaben.versandliste');
            Route::middleware('eduksx.step-up')->group(function (): void {
                Route::post('/{campaign}/versand', 'send')->name('angaben.versenden');
                Route::post('/{campaign}/briefe', 'letters')->name('angaben.briefe');
                Route::post('/{campaign}/einladungen/{invitation}/pin', 'renew')->name('angaben.pin-neu');
                Route::put('/{campaign}/abschluss', 'close')->name('angaben.abschliessen');
            });
        });
    });
});

// Kleine Angaben der Redaktion direkt in den Ansichten; der Controller prüft das Recht je Organisation
Route::controller(PruefstandController::class)->prefix('redaktion')->middleware(['auth', 'can:content.edit'])->name('redaktion.')->group(function (): void {
    Route::put('/relevanz/{org}/{eintrag}', 'relevance')->name('relevanz');
    Route::put('/pruefliste/{org}', 'review')->name('pruefliste');
    Route::put('/empfaenger/{org}/{rolle}', 'recipient')->name('empfaenger');
});

Route::post('/csp-bericht', CspReportController::class)->middleware('throttle:csp-bericht')->name('csp-bericht');

// Unbekannte Adressen laufen durch die Middleware «web», damit die Fehlerseite in der Anwendung erscheint
Route::fallback(fn () => abort(404));
