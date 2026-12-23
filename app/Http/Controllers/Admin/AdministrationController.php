<?php

namespace App\Http\Controllers\Admin;

use App\Fachlogik\Mitteilungen;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Loeschfristen;
use EduKSX\Core\Mail\MailConnections;
use EduKSX\Core\Security\SecurityLog;
use EduKSX\Core\Settings\SettingDefinition;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

final class AdministrationController extends Controller
{
    private const PER_PAGE = 100;

    public function index(): Response
    {
        return Inertia::render('admin/uebersicht', [
            'zahlen' => [
                'konten' => User::query()->where('is_active', true)->count(),
                'ohneZweitenFaktor' => User::query()->where('is_active', true)->where('role', '<>', 'reader')->whereNull('two_factor_confirmed_at')->count(),
                'dienstkonten' => DB::table('service_accounts')->where('status', 'active')->count(),
            ],
            'mail' => MailConnections::configured(),
        ]);
    }

    /** Betrieb: Mitteilungen und Löschfristen, je mit Vorschau dessen, was der nächste Lauf täte. */
    public function operations(Mitteilungen $notices, Loeschfristen $retention, Settings $settings): Response
    {
        return Inertia::render('admin/betrieb', [
            'einstellungen' => array_map(fn (SettingDefinition $d): array => ['key' => $d->key, 'typ' => $d->type, 'name' => $d->label, 'wert' => $settings->get($d->key), 'von' => $d->min, 'bis' => $d->max, 'gesperrt' => $settings->locked($d->key)], array_values(self::own($settings))),
            'versand' => MailConnections::configured(),
            'mitteilungen' => array_map(fn (array $m): array => [
                'name' => $m['name'], 'organisation' => $m['organisation'], 'ohneAdresse' => $m['ohne_adresse'],
                'adressen' => array_map(fn (string $email, array $changes): array => ['email' => $email, 'pruefen' => count(array_filter($changes, fn (array $c): bool => ! $c['zur_kenntnis'])), 'kenntnis' => count(array_filter($changes, fn (array $c): bool => $c['zur_kenntnis']))], array_keys($m['adressen']), $m['adressen']),
            ], $notices->pending()),
            'loeschen' => $retention->run(true),
        ]);
    }

    /** @return array<string, SettingDefinition> Nur die Einstellungen dieser Seite; der Core bringt weitere mit */
    private static function own(Settings $settings): array
    {
        return array_filter($settings->definitions(), fn (string $key): bool => str_starts_with($key, 'mcp.') || str_starts_with($key, 'mitteilungen.') || str_starts_with($key, 'loeschfristen.'), ARRAY_FILTER_USE_KEY);
    }

    public function saveOperations(Request $request, Settings $settings): RedirectResponse
    {
        $values = array_intersect_key((array) $request->validate(['werte' => ['required', 'array']])['werte'], self::own($settings));
        try {
            $changed = $settings->set($values, $request->user()?->id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['werte' => $e->getMessage()]);
        }
        if ($changed !== []) {
            SecurityLog::record('settings.updated', details: ['keys' => implode(' ', $changed)]);
        }

        return back()->with('status', 'Die Einstellungen sind gespeichert.');
    }

    /** Sicherheitsprotokoll und Änderungen an Inhalten, neueste zuerst. */
    public function log(Request $request): Response
    {
        $security = $request->query('art') !== 'inhalte';
        $page = max(1, $request->integer('seite', 1));
        $names = User::query()->pluck('name', 'id');
        $rows = $security
            ? DB::table('security_events')->orderByDesc('id')->forPage($page, self::PER_PAGE + 1)->get(['occurred_at', 'actor_id', 'actor_type', 'action', 'details'])
            : DB::table('data_changes')->orderByDesc('id')->forPage($page, self::PER_PAGE + 1)->get(['occurred_at', 'actor_id', 'actor_type', 'action', 'subject_type', 'subject_id', 'changes']);

        return Inertia::render('admin/protokoll', [
            'art' => $security ? 'sicherheit' : 'inhalte', 'seite' => $page, 'mehr' => $rows->count() > self::PER_PAGE,
            'eintraege' => $rows->take(self::PER_PAGE)->map(function (object $r) use ($names, $security): array {
                $details = json_decode((string) ($security ? $r->details : $r->changes), true) ?: [];
                if (isset($details['account'])) {
                    $details['account'] = $names[$details['account']] ?? 'gelöschtes Konto';
                }

                return [
                    'am' => (string) $r->occurred_at, 'von' => $r->actor_id === null ? $r->actor_type : ($names[$r->actor_id] ?? 'gelöschtes Konto'), 'aktion' => $r->action,
                    'was' => $security ? '' : class_basename((string) $r->subject_type).' '.$r->subject_id,
                    'angaben' => $security ? implode(', ', array_map(fn (int|string $k, mixed $v): string => "{$k}: ".(is_scalar($v) ? (string) $v : (string) json_encode($v, JSON_UNESCAPED_UNICODE)), array_keys($details), $details)) : implode(', ', array_keys($details)),
                ];
            })->values()->all(),
        ]);
    }
}
