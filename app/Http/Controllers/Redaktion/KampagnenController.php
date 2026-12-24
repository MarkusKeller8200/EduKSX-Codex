<?php

namespace App\Http\Controllers\Redaktion;

use App\Angaben\Rueckmeldung;
use App\Angaben\Traeger;
use App\Angaben\Versand;
use App\Http\Controllers\Controller;
use App\Models\Kampagne;
use App\Models\Korrektur;
use App\Models\Pruefeinladung;
use App\Models\Standort;
use Carbon\CarbonImmutable;
use EduKSX\Core\Mail\MailConnections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Kampagne «Angaben prüfen»: Einladungen, Versand der PIN, Status und Entscheid über Korrekturen (CDX-F-40). */
final class KampagnenController extends Controller
{
    public function index(Request $request): Response
    {
        $campaigns = Kampagne::query()->whereNull('deleted_at')->orderByDesc('starts_on')->orderByDesc('created_at')->get();
        $chosen = $campaigns->firstWhere('id', $request->query('kampagne')) ?? $campaigns->first();

        return Inertia::render('redaktion/angaben', [
            'kampagnen' => $campaigns->map(fn (Kampagne $k): array => [...$k->only(['id', 'name', 'starts_on', 'ends_on', 'status']), 'statustext' => Kampagne::STATUSES[$k->status], 'auswahl' => $k->selectionText()])->all(),
            // je Schulträger Gemeindeart und Bezirk, für die Auswahl beim Anlegen (#70)
            'traeger' => Traeger::all()->map(fn (Traeger $t): array => ['art' => $t->kind(), 'bezirk' => $t->district()])->all(),
            'gewaehlt' => $chosen?->id,
            'einladungen' => $chosen === null ? [] : $this->rows($chosen),
            'korrekturen' => $chosen === null ? [] : $this->corrections($chosen),
            'csrf' => csrf_token(), 'versand' => MailConnections::configured(), 'schub' => Versand::BATCH,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['required', 'date_format:Y-m-d', 'after:today', 'after_or_equal:starts_on'],
            'arten' => ['array'], 'arten.*' => ['string', Rule::in(Traeger::all()->map(fn (Traeger $t): string => $t->kind())->unique()->all())],
            'bezirke' => ['array'], 'bezirke.*' => ['string', Rule::in(Traeger::all()->map(fn (Traeger $t): string => $t->district())->unique()->all())]]);
        $selection = ['kinds' => array_values(array_unique($data['arten'] ?? [])), 'districts' => array_values(array_unique($data['bezirke'] ?? []))];
        $selection = $selection['kinds'] === [] && $selection['districts'] === [] ? null : $selection;
        if (Traeger::selected($selection)->isEmpty()) {
            throw ValidationException::withMessages(['arten' => 'Zu dieser Auswahl gibt es keinen Schulträger.']);
        }
        if (Kampagne::query()->whereNull('deleted_at')->where('status', '<>', 'closed')->exists()) {
            throw ValidationException::withMessages(['name' => 'Es läuft schon eine Kampagne. Bitte sie zuerst abschliessen.']);
        }
        $campaign = Kampagne::query()->create(['name' => $data['name'], 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'], 'selection' => $selection, 'status' => 'draft', 'created_by_id' => $request->user()?->id]);
        $count = Versand::prepare($campaign);

        return redirect()->route('redaktion.angaben', ['kampagne' => $campaign->id])->with('status', "Die Kampagne ist angelegt, {$count} Einladungen sind vorbereitet. Verschickt ist noch nichts.");
    }

    /** Nächster Schub E-Mails */
    public function send(Kampagne $campaign): RedirectResponse
    {
        $this->start($campaign);
        ['sent' => $sent, 'failed' => $failed] = Versand::mails($campaign);

        return back()->with('status', "{$sent} Einladungen verschickt.".($failed > 0 ? " {$failed} liessen sich nicht zustellen und stehen nun bei den Briefen." : ''));
    }

    /** Nächster Schub Briefe als Druckseite; die PIN stehen nur in dieser Antwort */
    public function letters(Kampagne $campaign): HttpResponse
    {
        $this->start($campaign);

        return $this->print($campaign, Versand::letters($campaign));
    }

    /** Neuer PIN für einen Schulträger (verloren, gesperrt oder nochmals prüfen) */
    public function renew(Kampagne $campaign, Pruefeinladung $invitation): HttpResponse
    {
        abort_unless($invitation->campaign_id === $campaign->id, 404);
        $this->start($campaign);

        return $this->print($campaign, Versand::letters($campaign, $invitation));
    }

    public function close(Kampagne $campaign): RedirectResponse
    {
        $campaign->update(['status' => 'closed']);
        $campaign->invitations()->whereIn('status', ['prepared', 'sent', 'redeemed', 'locked'])->get()->each(fn (Pruefeinladung $i) => $i->update(['status' => 'expired', 'pin_prefix' => null, 'pin_hash' => '']));

        return back()->with('status', 'Die Kampagne ist abgeschlossen. Offene PIN gelten nicht mehr.');
    }

    public function decide(Request $request, Korrektur $correction): RedirectResponse
    {
        $accept = (bool) $request->validate(['uebernehmen' => ['required', 'boolean']])['uebernehmen'];
        Rueckmeldung::decide($correction, $accept, $request->user() ?? abort(401));

        return back()->with('status', $accept ? 'Die Korrektur ist übernommen.' : 'Die Korrektur ist abgelehnt.');
    }

    /** Versandliste ohne PIN */
    public function export(Kampagne $campaign): StreamedResponse
    {
        $rows = $this->rows($campaign);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\u{FEFF}");
            fputcsv($out, ['schultraeger', 'art', 'funktionsadresse', 'versand', 'status'], ';', escape: '');
            foreach ($rows as $row) {
                // Tabellenprogramme führen Zellen aus, die mit = + - @ beginnen
                fputcsv($out, array_map(fn (?string $v): string => preg_match('/^[=+\-@]/', (string) $v) === 1 ? "'{$v}" : (string) $v, [$row['name'], $row['art'], $row['email'], $row['kanal'], $row['statustext']]), ';', escape: '');
            }
            fclose($out);
        }, 'versandliste.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function start(Kampagne $campaign): void
    {
        abort_if($campaign->status === 'closed', 409);
        if ($campaign->status === 'draft') {
            $campaign->update(['status' => 'open']);
        }
    }

    /** @param  list<array<string, mixed>>  $letters */
    private function print(Kampagne $campaign, array $letters): HttpResponse
    {
        return response()->view('briefe', ['briefe' => $letters, 'bis' => CarbonImmutable::parse($campaign->ends_on)->format('d.m.Y')], 200, ['Cache-Control' => 'no-store, private']);
    }

    /** @return list<array{id: string, name: string, art: string, email: string|null, kanal: string, status: string, statustext: string}> */
    private function rows(Kampagne $campaign): array
    {
        $owners = Traeger::all()->keyBy(fn (Traeger $t): string => $t->row->id);
        $rows = $campaign->invitations()->get()->map(fn (Pruefeinladung $i): array => [
            'id' => $i->id, 'name' => $owners->get((string) ($i->school_community_id ?? $i->municipality_id))?->name() ?? '?', 'art' => $owners->get((string) ($i->school_community_id ?? $i->municipality_id))?->kind() ?? '',
            'email' => $i->recipient_email, 'kanal' => $i->channel === 'email' ? 'E-Mail' : 'Brief', 'status' => $i->status, 'statustext' => Pruefeinladung::STATUSES[$i->status],
        ]);

        return array_values($rows->sortBy(fn (array $r): string => str($r['name'])->ascii('de')->lower()->toString())->all());
    }

    /** @return list<array<string, mixed>> */
    private function corrections(Kampagne $campaign): array
    {
        $names = array_column($this->rows($campaign), 'name', 'id');
        $list = Korrektur::query()->whereIn('invitation_id', array_keys($names))->orderByRaw("status = 'proposed' desc")->orderBy('created_at')->get();
        $sites = Standort::query()->whereIn('id', $list->where('target_table', 'school_sites')->pluck('target_id')->filter())->pluck('name', 'id');

        return array_values($list->map(fn (Korrektur $c): array => [
            'id' => $c->id, 'traeger' => $names[$c->invitation_id], 'bereich' => $c->target_table === 'school_sites' ? ($sites[$c->target_id] ?? 'Schulanlagen') : 'Schulträger',
            'feld' => Rueckmeldung::FIELDS[$c->field_name], 'alt' => $c->old_value, 'neu' => $c->new_value, 'status' => $c->status, 'statustext' => Korrektur::STATUSES[$c->status],
        ])->all());
    }
}
