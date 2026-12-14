<?php

namespace Beike\Ai\Http\Middleware;

use Beike\Ai\Services\Mcp\McpApiKeyService;
use Beike\Ai\Support\McpRateLimiter;
use Beike\Ai\Support\ToolExecutionContext;
use Closure;
use Illuminate\Http\Request;

class McpApiKeyMiddleware
{
    private McpApiKeyService $apiKeyService;

    private McpRateLimiter $rateLimiter;

    public function __construct(McpApiKeyService $apiKeyService, McpRateLimiter $rateLimiter)
    {
        $this->apiKeyService = $apiKeyService;
        $this->rateLimiter   = $rateLimiter;
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $apiKey = $request->header('X-MCP-API-Key');

        if (! $apiKey) {
            return response()->json([
                'jsonrpc' => '2.0',
                'error'   => [
                    'code'    => -32001,
                    'message' => 'API Key required',
                ],
                'id' => null,
            ], 401);
        }

        $validation = $this->apiKeyService->validate($apiKey);

        if (! $validation['valid']) {
            return response()->json([
                'jsonrpc' => '2.0',
                'error'   => [
                    'code'    => -32001,
                    'message' => 'Invalid or expired API Key',
                ],
                'id' => null,
            ], 401);
        }

        $keyModel = $validation['key_model'];

        if ($this->rateLimiter->isLimited($apiKey, $keyModel->rate_limit)) {
            return response()->json([
                'jsonrpc' => '2.0',
                'error'   => [
                    'code'    => -32002,
                    'message' => 'Rate limit exceeded',
                ],
                'id' => null,
            ], 429);
        }

        $this->injectContext($keyModel);
        $this->apiKeyService->updateLastUsed($keyModel);

        return $next($request);
    }

    private function injectContext($keyModel): void
    {
        $context = app(ToolExecutionContext::class);
        $context->clear();
        $context->set([
            'mcp_api_key'       => $keyModel,
            'mcp_allowed_tools' => $keyModel->allowed_tools,
        ]);
    }
}
