<?php

use Beike\Ai\Http\Controllers\Agent\AgentMcpCompatController;
use Beike\Ai\Http\Middleware\McpApiKeyMiddleware;
use Beike\Ai\Services\Mcp\BeikeShopMcpServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// Mcp::web() registers JSON-RPC and SSE endpoints under the given path.
// Combined with the 'ai/mcp' prefix, the full endpoint is POST /ai/mcp

Route::middleware([McpApiKeyMiddleware::class])
    ->prefix('ai/mcp')
    ->group(function () {
        Mcp::web('/', BeikeShopMcpServer::class);
    });

Route::middleware([McpApiKeyMiddleware::class])
    ->prefix('ai/agent')
    ->group(function () {
        Route::get('tools', [AgentMcpCompatController::class, 'tools']);
        Route::post('call', [AgentMcpCompatController::class, 'call']);
    });
