<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Mail\MailConnections;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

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
