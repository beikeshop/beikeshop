<?php

namespace Beike\Ai\Services\Mcp;

use Beike\Ai\Services\AiExtensionService;
use Illuminate\Support\Facades\Cache;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Contracts\Transport;
use Laravel\Mcp\Server\Transport\StdioTransport;

class BeikeShopMcpServer extends Server
{
    protected string $name = 'BeikeShop MCP Server';

    protected string $version = '1.0.0';

    protected string $instructions = 'BeikeShop MCP Server 提供电商管理工具集。使用前请确保 API Key 有相应工具的访问权限。';

    protected array $tools = [];

    /**
     * Laravel MCP 默认每页仅返回 15 个工具；BeikeShop 核心+插件工具超过该数量，
     * 若不提高分页上限，客户洞察等后续工具不会出现在 MCP 客户端列表中。
     */
    public int $maxPaginationLength = 100;

    public int $defaultPaginationLength = 100;

    private int $cacheTtl = 3600;

    public function __construct(Transport $transport)
    {
        parent::__construct($transport);
    }

    protected function boot(): void
    {
        $this->loadTools();

        if ($this->transport instanceof StdioTransport) {
            $this->authenticateFromEnv();
        }
    }

    protected function loadTools(): void
    {
        // Resolve allowed_tools from current context (set by McpContextBuilder::buildFromApiKey)
        $context      = app(\Beike\Ai\Support\ToolExecutionContext::class);
        $allowedTools = $context->mcpAllowedTools();
        $apiKey       = $context->get('mcp_api_key');

        // Build a cache key that is unique per API Key + allowed_tools combination
        $cacheSuffix = $apiKey ? $apiKey->id . '_' . md5(json_encode($allowedTools ?? [])) : 'global';
        $cacheKey    = 'mcp_tool_names_' . $cacheSuffix;

        $cachedToolNames = Cache::get($cacheKey);

        if ($cachedToolNames !== null) {
            foreach ($cachedToolNames as $name => $class) {
                try {
                    $baseTool      = app($class);
                    $this->tools[] = new McpToolAdapter($name, $baseTool);
                } catch (\Throwable $e) {
                    logger()->warning("MCP tool '{$name}' failed to load from cache: " . $e->getMessage());
                }
            }

            return;
        }

        $extensionService = app(AiExtensionService::class);
        $toolNames        = [];

        foreach ($extensionService->getToolRegistrations() as $name => $class) {
            // Filter: only load tools that are allowed for this API Key
            // null = allow all, [] = allow none, ['tool_a'] = only allow tool_a
            if ($allowedTools === null) {
                // null means no restriction, allow all
            } elseif ($allowedTools === [] || ! in_array($name, $allowedTools, true)) {
                continue;
            }

            try {
                $baseTool         = app($class);
                $this->tools[]    = new McpToolAdapter($name, $baseTool);
                $toolNames[$name] = $class;
            } catch (\Throwable $e) {
                logger()->warning("MCP tool '{$name}' failed to load: " . $e->getMessage());

                continue;
            }
        }

        Cache::put($cacheKey, $toolNames, $this->cacheTtl);
    }

    protected function authenticateFromEnv(): void
    {
        $contextBuilder = app(McpContextBuilder::class);
        $contextBuilder->buildFromEnv();
    }

    public function clearToolCache(): void
    {
        // Clear old global cache key (legacy)
        Cache::forget('mcp_tool_names');

        // Per-key caches use TTL and will expire automatically.
        // For immediate refresh, the caller should re-instantiate the server.
        $this->tools = [];
    }

    public function getLoadedTools(): array
    {
        return $this->tools;
    }
}
