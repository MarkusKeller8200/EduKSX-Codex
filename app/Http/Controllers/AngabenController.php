<?php

namespace App\Http\Controllers;

use App\Angaben\Pin;
use App\Angaben\Rueckmeldung;
use App\Angaben\Traeger;
use App\Models\Pruefeinladung;
use App\Models\Standort;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

/**
 * Angaben prüfen (CDX-F-40): Die Schulverwaltung löst ihren PIN ein, bestätigt die Angaben ihres Schulträgers oder reicht
 * Korrekturen ein. Kein Konto; die Prüfsitzung gilt eine Stunde und nur für diesen Schulträger.
 */
final class AngabenController extends Controller
{
    private const SESSION = 'angaben_pruefen';

    public function show(Request $request): Response
    {
        $invitation = $this->invitation($request);

        return $this->page('angaben-pruefen', [], ['traeger' => $invitation === null ? null : $this->owner(Traeger::of($invitation)), 'abschluss' => $request->session()->get('abschluss')]);
    }

    public function redeem(Request $request): RedirectResponse
    {
        $request->validate(['pin' => ['required', 'string', 'max:40']]);
        $invitation = Pin::redeem((string) $request->string('pin'));
        if ($invitation === null) {
            throw ValidationException::withMessages(['pin' => 'Dieser PIN gilt nicht. Bitte die Eingabe prüfen. Ist er abgelaufen, gesperrt oder schon verwendet, stellt die Redaktion einen neuen aus.']);
        }
        $request->session()->regenerate();
        $request->session()->put(self::SESSION, ['id' => $invitation->id, 'bis' => now()->addHour()->getTimestamp()]);

        return redirect()->route('angaben');
    }

    public function submit(Request $request): RedirectResponse
    {
        $invitation = $this->invitation($request) ?? throw ValidationException::withMessages(['pin' => 'Die Prüfsitzung ist abgelaufen. Bitte den PIN nochmals eingeben.']);
        $text = ['nullable', 'string', 'max:300'];
        $input = $request->validate([
            'alles_stimmt' => ['required', 'boolean'],
            'verwaltungen' => ['array'], 'verwaltungen.*' => ['array:'.implode(',', ['authority_name', 'contact_office', 'street', 'postal_locality', 'phone', 'email', 'website_url'])],
            'verwaltungen.*.authority_name' => $text, 'verwaltungen.*.contact_office' => $text, 'verwaltungen.*.street' => $text, 'verwaltungen.*.phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+() \/.-]+$/'],
            'verwaltungen.*.postal_locality' => ['nullable', 'string', 'max:120', 'regex:/^\d{4}\s+\S/u'],
            'verwaltungen.*.email' => ['nullable', 'email', 'max:200'], 'verwaltungen.*.website_url' => ['nullable', 'url:http,https', 'max:300'],
            'anlagen' => ['array'], 'anlagen.*' => ['array:belongs,school_level'], 'anlagen.*.belongs' => ['required', 'boolean'], 'anlagen.*.school_level' => ['nullable', Rule::in(['P', 'S', 'V'])],
            'fehlend' => ['nullable', 'string', 'max:3000'], 'mitglieder' => ['nullable', 'string', 'max:1000'], 'bemerkung' => ['nullable', 'string', 'max:3000'],
        ]);
        $differences = Rueckmeldung::differences(Traeger::of($invitation), $input);
        if ($request->boolean('alles_stimmt') && $differences !== []) {
            throw ValidationException::withMessages(['alles_stimmt' => 'Es sind Änderungen erfasst. Bitte «Korrekturen einreichen» wählen.']);
        }
        if (! $request->boolean('alles_stimmt') && $differences === []) {
            throw ValidationException::withMessages(['alles_stimmt' => 'Es ist nichts geändert. Bitte «Alles stimmt – bestätigen» wählen.']);
        }
        Rueckmeldung::submit($invitation, $differences);
        $request->session()->forget(self::SESSION);
        $count = count($differences);

        return redirect()->route('angaben')->with('abschluss', $differences === [] ? 'Die Angaben sind bestätigt. Vielen Dank.'
            : ($count === 1 ? 'Eine Korrektur ist eingereicht.' : "{$count} Korrekturen sind eingereicht.").' Die Redaktion prüft sie. Vielen Dank.');
    }

    public function leave(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION);

        return redirect()->route('angaben');
    }

    private function invitation(Request $request): ?Pruefeinladung
    {
        $session = $request->session()->get(self::SESSION);
        if (! is_array($session) || Carbon::createFromTimestamp((int) $session['bis'])->isPast()) {
            return null;
        }
        $invitation = Pruefeinladung::query()->with('campaign')->whereKey((string) $session['id'])->first();

        return $invitation !== null && $invitation->status === 'redeemed' && Pin::usable($invitation) ? $invitation : null;
    }

    /** @return array<string, mixed> */
    private function owner(Traeger $owner): array
    {
        return [
            'name' => $owner->name(), 'art' => $owner->kind(), 'mitglieder' => $owner->members(),
            'verwaltungen' => $owner->administrations()->map(fn (Standort $s): array => ['id' => $s->id, 'vsa' => $s->getAttribute('vsa_code'), 'werte' => Traeger::administration($s)])->all(),
            'anlagen' => $owner->sites()->map(fn (Standort $s): array => ['id' => $s->id, 'name' => $s->name, 'ort' => $s->locality, 'stufe' => $s->school_level])->all(),
            'felder' => Rueckmeldung::FIELDS,
        ];
    }
}
