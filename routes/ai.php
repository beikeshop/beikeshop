<?php

use Beike\Ai\Services\Mcp\BeikeShopMcpServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

Route::prefix('ai/mcp')->group(function () {
    foreach (config('ai.mcp.servers', []) as $name => $serverConfig) {
        Mcp::web("/{$name}", BeikeShopMcpServer::class);
    }
});
