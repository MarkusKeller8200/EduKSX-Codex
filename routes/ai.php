<?php

use App\Http\Middleware\McpAktiv;
use App\Mcp\CodexServer;
use Laravel\Mcp\Facades\Mcp;

// MCP-Server (#40): Streamable HTTP, öffentlich und nur lesend. Keine Sitzung, kein Cookie; Eingaben werden nicht protokolliert.
Mcp::web('/mcp', CodexServer::class)->middleware([McpAktiv::class, 'throttle:mcp']);
