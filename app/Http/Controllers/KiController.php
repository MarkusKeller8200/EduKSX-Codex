<?php

namespace App\Http\Controllers;

use App\Ki\Anbieter;
use App\Ki\Auskunft;
use App\Ki\KiFehler;
use App\Ki\Personenangaben;
use App\Ki\Zugang;
use App\Models\Publisher;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Fragen an die Rechtssammlung mit dem eigenen Schlüssel bei einem KI-Anbieter (#54) */
final class KiController extends Controller implements HasMiddleware
{
    /** @return list<Middleware> */
    public static function middleware(): array
    {
        return [new Middleware(function (Request $request, callable $next) {
            abort_unless(app(Settings::class)->enabled('ki.aktiv'), 404);

            return $next($request);
        })->except('destroy')];   // den eigenen Schlüssel entfernen geht immer
    }

    public function show(Request $request): Response
    {
        return $this->page('ki', [], [
            'zugang' => Zugang::of($request)?->shown(),
            'anbieter' => array_map(fn (string $id, array $p): array => ['id' => $id, 'name' => $p['name'], 'ort' => $p['ort'], 'hinweis' => $p['hinweis'], 'schluessel' => $p['schluessel'], 'produkt' => $p['produkt'] ?? false], array_keys((array) config('ki.providers')), (array) config('ki.providers')),
            'modelle' => $request->session()->get('ki.modelle'),
        ]);
    }

    /** Ohne Modell: Schlüssel prüfen und Modelle nennen. Mit Modell: speichern. */
    public function store(Request $request, Anbieter $provider): RedirectResponse
    {
        $data = $request->validate([
            'anbieter' => ['required', Rule::in(array_keys((array) config('ki.providers')))],
            'schluessel' => ['required', 'string', 'min:10', 'max:400', 'regex:/^[\x21-\x7E]+$/'],
            'produkt' => ['nullable', Rule::requiredIf(fn (): bool => (bool) config("ki.providers.{$request->string('anbieter')}.produkt")), 'regex:/^\d{1,12}$/'],
            'modell' => ['nullable', 'string', 'max:120'],
        ], ['schluessel.regex' => 'Der Schlüssel darf keine Leerzeichen und Umlaute enthalten.', 'produkt.regex' => 'Die Produkt-ID besteht nur aus Ziffern.', 'produkt.required' => 'Bitte die Produkt-ID angeben.']);
        $access = new Zugang($data['anbieter'], $data['schluessel'], $data['produkt'] ?? null, $data['modell'] ?? '');
        try {
            $models = $provider->models($access);
        } catch (KiFehler $e) {
            throw ValidationException::withMessages(['schluessel' => $e->getMessage()]);
        }
        if ($models === []) {
            throw ValidationException::withMessages(['schluessel' => 'Mit diesem Schlüssel ist kein passendes Modell verfügbar.']);
        }
        if ($access->model === '') {
            return back()->with('ki.modelle', $models);
        }
        if (! in_array($access->model, $models, true)) {
            throw ValidationException::withMessages(['modell' => 'Dieses Modell ist nicht verfügbar.']);
        }
        $access->save($request);

        return back()->with('status', $request->user() === null ? 'Der Schlüssel gilt bis zum Ende dieser Sitzung.' : 'Der Schlüssel ist verschlüsselt in Ihrem Konto gespeichert.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Zugang::forget($request);

        return back()->with('status', 'Der Schlüssel ist entfernt.');
    }

    /** Antwort als Zeilen mit je einem JSON-Objekt: Schritte, zuletzt Antwort oder Fehler */
    public function ask(Request $request, Auskunft $assistant): StreamedResponse
    {
        $data = $request->validate([
            'frage' => ['required', 'string', 'min:8', 'max:1000'],
            'org' => ['nullable', 'string', 'max:80'],
            'verlauf' => ['array', 'max:3'], 'verlauf.*.frage' => ['required', 'string', 'max:1000'], 'verlauf.*.antwort' => ['required', 'string', 'max:4000'],
        ], ['frage.min' => 'Bitte eine ganze Frage stellen.']);
        $access = Zugang::of($request) ?? throw ValidationException::withMessages(['frage' => 'Bitte zuerst den eigenen Schlüssel hinterlegen.']);
        $before = array_map(fn (array $v): array => ['frage' => $v['frage'], 'antwort' => Personenangaben::in($v['antwort']) ? 'weggelassen' : $v['antwort']], array_values($data['verlauf'] ?? []));
        if (Personenangaben::in(implode("\n", [$data['frage'], ...array_column($before, 'frage')]))) {
            throw ValidationException::withMessages(['frage' => 'Die Frage enthält vermutlich Angaben zu einer Person (Name, E-Mail, Telefon oder AHV-Nummer). Bitte ohne diese Angaben stellen.']);
        }
        $publisher = isset($data['org']) ? Publisher::query()->where('publisher_key', $data['org'])->where('level', 'municipal')->whereNull('deleted_at')->first() : null;
        $slot = $this->slot() ?? throw ValidationException::withMessages(['frage' => 'Gerade sind viele Fragen in Arbeit. Bitte in einer Minute nochmals versuchen.']);

        return response()->stream(function () use ($assistant, $access, $data, $before, $publisher, $slot): void {
            ignore_user_abort(true);   // sonst bliebe der Platz belegt
            try {
                foreach ($assistant->answer($access, $data['frage'], $before, $publisher) as $step) {
                    self::line($step);
                    if (connection_aborted() === 1) {
                        break;   // abgebrochen: keinen weiteren Aufruf auf Kosten der Person
                    }
                }
            } catch (KiFehler $e) {
                self::line(['fehler' => $e->getMessage()]);
            } catch (Throwable $e) {
                // ohne Meldung: Ein Fehler der Datenbank enthielte die Suchwörter der Frage
                Log::error('Fragen (KI): Fehler', ['art' => $e::class, 'stelle' => basename($e->getFile()).':'.$e->getLine()]);
                self::line(['fehler' => 'Die Frage liess sich nicht beantworten. Bitte nochmals versuchen.']);
            } finally {
                $slot();
            }
        }, 200, ['Content-Type' => 'application/x-ndjson; charset=utf-8', 'Cache-Control' => 'private, no-store', 'X-Accel-Buffering' => 'no']);
    }

    /** @return (callable(): mixed)|null Freigabe des Platzes; null = alle belegt */
    private function slot(): ?callable
    {
        for ($i = 0; $i < (int) config('ki.plaetze'); $i++) {
            $lock = Cache::lock("ki:platz:{$i}", 3 * (int) config('ki.sekunden'));
            if ($lock->get()) {
                return $lock->release(...);
            }
        }

        return null;
    }

    /** @param  array<string, mixed>  $data */
    private static function line(array $data): void
    {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)."\n";
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }
}
