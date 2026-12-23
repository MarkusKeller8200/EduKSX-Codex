<?php

namespace App\Http\Controllers\Api;

use App\Fachlogik\Pruefstand;
use App\Http\Controllers\Controller;
use App\Models\Empfaenger;
use App\Models\Publisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Empfänger der Mitteilungen bei Rechtsänderungen je Organisation (CDX-F-32). Ohne Eintrag gilt die Vorgabe: alle vier Rollen. */
final class EmpfaengerController extends Controller
{
    public function index(string $key): JsonResponse
    {
        return self::list(self::publisher($key));
    }

    /** Ersetzt die Liste: Rollen, die fehlen, erhalten keine Mitteilung mehr. */
    public function replace(Request $request, string $key): JsonResponse
    {
        $publisher = self::publisher($key);
        $data = $request->validate([
            'recipients' => ['present', 'array', 'max:4'], 'recipients.*.recipient_role' => ['required', 'distinct', Rule::in(Pruefstand::ROLES)], 'recipients.*.email' => ['nullable', 'email', 'max:200'],
            'recipients.*.notify_on' => ['required', Rule::in(['evidence_changed', 'all'])], 'recipients.*.is_active' => ['required', 'boolean'],
        ]);
        $given = array_column($data['recipients'], null, 'recipient_role');
        DB::transaction(function () use ($publisher, $given): void {
            foreach (Pruefstand::ROLES as $role) {
                $r = $given[$role] ?? null;
                Empfaenger::updateOrCreate(['publisher_id' => $publisher->id, 'recipient_role' => $role], $r === null ? ['is_active' => false] : ['is_active' => (bool) $r['is_active'], 'email' => $r['email'] ?? null, 'notify_on' => $r['notify_on']]);
            }
        });

        return self::list($publisher);
    }

    private static function list(Publisher $publisher): JsonResponse
    {
        $rows = Empfaenger::query()->where('publisher_id', $publisher->id)->whereNull('deleted_at')->get()->keyBy('recipient_role');

        return response()->json(['data' => array_map(fn (string $role): array => [
            'recipient_role' => $role, 'email' => $rows->get($role)?->getAttribute('email'), 'notify_on' => $rows->get($role)?->getAttribute('notify_on') ?? 'evidence_changed',
            'is_active' => (bool) ($rows->get($role)?->getAttribute('is_active') ?? true),
        ], Pruefstand::ROLES), 'meta' => ['limit' => count(Pruefstand::ROLES), 'next_cursor' => null, 'has_more' => false], 'links' => ['next' => null]])->header('Cache-Control', 'private, no-store');
    }

    private static function publisher(string $key): Publisher
    {
        return Publisher::query()->where('publisher_key', $key)->where('level', 'municipal')->whereNull('deleted_at')->firstOrFail();
    }
}
