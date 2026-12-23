<?php

namespace App\Http\Middleware;

use Closure;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** MCP-Server nur, solange er unter Administration › Betrieb eingeschaltet ist */
final class McpAktiv
{
    public function __construct(private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->settings->enabled('mcp.aktiv'), 404);

        return $next($request);
    }
}
