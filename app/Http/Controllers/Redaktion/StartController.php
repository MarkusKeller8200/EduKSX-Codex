<?php

namespace App\Http\Controllers\Redaktion;

use App\Angaben\Traeger;
use App\Http\Controllers\Controller;
use App\Models\Inhaltsaenderung;
use App\Models\Korrektur;
use App\Models\Publisher;
use App\Models\User;
use App\Nachfuehrung\Nachfuehrung;
use App\Pflege\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Einstieg der Redaktion: was zu tun ist und welche Sammlungen das Konto pflegt. */
final class StartController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $shared = Gate::allows('shared_content.edit');
        $publishers = Publisher::query()->where('level', 'municipal')->whereNull('deleted_at')->when(! $shared, fn ($q) => $q->whereKey($user->publishers()->pluck('publishers.id')))->orderBy('name')->get();
        $drafts = DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->where('act_versions.status', 'draft')->whereNull('legal_acts.deleted_at')->groupBy('publisher_id')->selectRaw('publisher_id, count(*) as n')->pluck('n', 'publisher_id');
        $inbox = DB::table('intake_documents')->where('status', 'pending')->groupBy('publisher_id')->selectRaw('publisher_id, count(*) as n')->pluck('n', 'publisher_id');
        $taken = Publisher::query()->get(['municipality_id', 'school_community_id']);

        return Inertia::render('redaktion/start', [
            'gemeinsam' => $shared,
            'teile' => array_map(fn (array $t): string => $t['label'], Format::TYPES),
            'sammlungen' => $publishers->map(fn (Publisher $p): array => ['key' => $p->publisher_key, 'name' => $p->name, 'entwuerfe' => (int) ($drafts[$p->id] ?? 0), 'eingang' => (int) ($inbox[$p->id] ?? 0)])->all(),
            'entwuerfe' => $shared ? Inhaltsaenderung::query()->where('publication_status', 'draft')->count() : 0,
            'korrekturen' => $shared ? Korrektur::query()->where('status', 'proposed')->count() : 0,
            'fassungen' => $shared ? Nachfuehrung::pending()->count() : 0,
            'traeger' => $shared ? Traeger::all()->reject(fn (Traeger $t): bool => $taken->contains($t->isCommunity() ? 'school_community_id' : 'municipality_id', $t->row->id))
                ->map(fn (Traeger $t): array => ['key' => ($t->isCommunity() ? 'sg:' : 'eg:').$t->name(), 'name' => "{$t->name()} ({$t->kind()})"])->values()->all() : [],
        ]);
    }
}
