<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ContentSecurityPolicy;
use App\Sammlung\Ablage;
use App\Support\Bereiche;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * PDF der Gemeinden für die Vorschau: deren Websites verbieten meist die Anzeige in fremden Rahmen, darum lädt der Server
 * die Datei. Nur erfasste Adressen, ohne Umleitung auf andere Rechner und nur PDF bis 25 MB; gespeichert wird nichts.
 */
class VorschauController extends Controller
{
    private const MAX_BYTES = 25 * 1024 * 1024;

    public function __invoke(Request $request, string $dokument): Response
    {
        $own = $this->stored($dokument, $request->query('fassung'));
        if ($own !== null) {
            return $this->pdf($own['body'], $dokument, $own['public']);
        }
        abort_unless((bool) config('codex.pdf_preview'), 404);
        $document = array_find(Bereiche::get('dokumente'), fn (array $d): bool => $d['vid'] === $dokument);
        $url = $document['url'] ?? null;
        abort_unless(is_string($url) && self::allowed($url), 404);
        try {
            $response = Http::timeout(20)->connectTimeout(5)->withOptions([
                'allow_redirects' => ['max' => 3, 'strict' => true, 'protocols' => ['https'], 'on_redirect' => function ($request, $response, $uri) use ($url): void {
                    // Weiterleitungen nur innerhalb derselben Website
                    if (self::site((string) $uri) !== self::site($url)) {
                        throw new ConnectionException('Weiterleitung auf eine andere Website.');
                    }
                }],
                'progress' => function ($total, $loaded): void {
                    if (max($total, $loaded) > self::MAX_BYTES) {
                        throw new ConnectionException('Datei zu gross.');
                    }
                },
            ])->get($url)->throw();
        } catch (ConnectionException|RequestException) {
            return $this->unavailable($url);
        }
        $body = $response->body();
        if (! str_starts_with($body, '%PDF-') || strlen($body) > self::MAX_BYTES) {
            return $this->unavailable($url);
        }

        return $this->pdf($body, $dokument);
    }

    /**
     * Von der Gemeinde hochgeladenes PDF; ohne Angabe die geltende Fassung. Entwürfe sieht nur, wer die Sammlung pflegt.
     *
     * @return array{body: string, public: bool}|null
     */
    private function stored(string $key, mixed $version): ?array
    {
        $row = DB::table('act_versions')->join('legal_acts', 'legal_acts.id', '=', 'legal_act_id')->where('act_key', $key)->whereNull('legal_acts.deleted_at')->whereNotNull('storage_reference')
            ->when(is_string($version) && Str::isUuid($version), fn ($q) => $q->where('act_versions.id', $version), fn ($q) => $q->where('act_versions.status', 'current'))
            ->first(['storage_reference', 'act_versions.status', 'publisher_id']);
        if ($row === null) {
            return null;
        }
        abort_if($row->status === 'draft' && ! Gate::allows('publisher.edit', $row->publisher_id), 404);

        return ['body' => Ablage::read($row->storage_reference) ?? abort(404), 'public' => $row->status !== 'draft'];
    }

    private function pdf(string $body, string $name, bool $public = true): Response
    {
        return response($body, 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.Str::slug($name).'.pdf"',
            'Cache-Control' => $public ? 'public, max-age=3600' : 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            ContentSecurityPolicy::EMBEDDABLE => '1',
        ]);
    }

    /** Nur öffentliche Websites, keine Adressen im eigenen Netz. */
    private static function allowed(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! is_string($host) || parse_url($url, PHP_URL_PORT) !== null || ! str_contains($host, '.')) {
            return false;
        }

        return filter_var($host, FILTER_VALIDATE_IP) === false && array_all(gethostbynamel($host) ?: [], fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false);
    }

    /** gemeinde.ch und www.gemeinde.ch gelten als dieselbe Website */
    private static function site(string $url): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST))) ?? '';
    }

    private function unavailable(string $url): Response
    {
        return response()->view('vorschau-nicht-moeglich', ['url' => $url], 502, [ContentSecurityPolicy::EMBEDDABLE => '1']);
    }
}
