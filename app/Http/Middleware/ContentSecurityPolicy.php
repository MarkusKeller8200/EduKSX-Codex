<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Content Security Policy mit Nonce, ergänzt die Kopfzeilen aus eduksx/core (frame-ancestors, frame-src, object-src,
 * base-uri). Ohne `CODEX_CSP_ENFORCE=true` nur als Report-Only; Verstösse landen über /csp-bericht im Protokoll.
 *
 * Seiten zum Einbetten auf fremden Websites (CX4) setzen EMBEDDABLE; nur sie dürfen in fremde Rahmen.
 */
class ContentSecurityPolicy
{
    /** Interne Kopfzeilen, verlassen den Server nie. */
    private const PENDING = 'X-Codex-Csp';

    public const EMBEDDABLE = 'X-Codex-Einbettbar';

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set(self::PENDING, implode('; ', self::policy($nonce)));
        }

        return $response;
    }

    /** Nach allen Middlewares (Ereignis RequestHandled), weil eduksx/core seine Kopfzeilen zuletzt setzt. */
    public static function finalize(Response $response): void
    {
        $headers = $response->headers;
        $pending = $headers->get(self::PENDING);
        $embeddable = $headers->get(self::EMBEDDABLE) === '1';
        $headers->remove(self::PENDING);
        $headers->remove(self::EMBEDDABLE);
        $core = (string) $headers->get('Content-Security-Policy');
        if ($embeddable) {
            $core = str_replace("frame-ancestors 'self'", 'frame-ancestors *', $core);
            $headers->remove('X-Frame-Options');
            $headers->set('Content-Security-Policy', $core);
        }
        if ($pending === null) {
            return;
        }
        if ((bool) config('codex.csp_enforce', false)) {
            $headers->set('Content-Security-Policy', implode('; ', array_filter([$core, $pending])));
        } else {
            $headers->set('Content-Security-Policy-Report-Only', $pending.'; report-uri /csp-bericht');
        }
    }

    /** @return list<string> */
    public static function policy(string $nonce): array
    {
        $tiles = parse_url((string) config('codex.map_tiles'), PHP_URL_HOST);
        $tiles = is_string($tiles) ? "https://{$tiles}" : '';

        return [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'nonce-{$nonce}'",
            // React und Leaflet setzen Stile als Attribut (style="…"); das erlaubt keine Skripte
            "style-src-attr 'unsafe-inline'",
            trim("img-src 'self' data: blob: {$tiles}"),
            "font-src 'self' data:",
            "connect-src 'self'",
            "worker-src 'self'",
            "manifest-src 'self'",
            "form-action 'self'",
        ];
    }
}
