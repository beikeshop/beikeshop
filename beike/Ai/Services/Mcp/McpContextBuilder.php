<?php

namespace Beike\Ai\Services\Mcp;

use Beike\Ai\Models\AiMcpApiKey;
use Beike\Ai\Support\ToolExecutionContext;

class McpContextBuilder
{
    public function buildFromApiKey(AiMcpApiKey $apiKey): ToolExecutionContext
    {
        $context = app(ToolExecutionContext::class);

        $context->set([
            'mcp_api_key'       => $apiKey,
            'mcp_allowed_tools' => $apiKey->allowed_tools,
            'mcp_rate_limit'    => $apiKey->rate_limit,
        ]);

        return $context;
    }

    public function buildFromEnv(): ToolExecutionContext
    {
        $apiKey = env('MCP_API_KEY');

        if (! $apiKey) {
            throw new \RuntimeException('MCP_API_KEY environment variable not set');
        }

        $apiKeyService = app(McpApiKeyService::class);
        $validation    = $apiKeyService->validate($apiKey);

        if (! $validation['valid']) {
            throw new \RuntimeException('Invalid MCP_API_KEY: ' . $validation['error']);
        }

        return $this->buildFromApiKey($validation['key_model']);
    }

    public function clear(): void
    {
        $context = app(ToolExecutionContext::class);
        $context->clear();
    }
}
