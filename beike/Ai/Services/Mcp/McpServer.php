<?php

namespace Beike\Ai\Services\Mcp;

use Beike\Ai\Services\Registry\ToolRegistry;
use Laravel\Ai\Tools\Request;

/**
 * MCP Server configuration and tool registry.
 *
 * This class manages MCP server configuration and provides a simple interface
 * for listing/executing tools. It does NOT handle the MCP protocol directly —
 * that is the responsibility of BeikeShopMcpServer (which extends Laravel\Mcp\Server).
 *
 * @see BeikeShopMcpServer For the actual MCP protocol server implementation
 */
class McpServer
{
    protected string $name;

    protected array $toolNames;

    public function __construct(string $name, array $toolNames = [])
    {
        $this->name      = $name;
        $this->toolNames = $toolNames;
    }

    /**
     * Get server information
     */
    public function info(): array
    {
        return [
            'name'        => $this->name,
            'version'     => config('ai.mcp.servers.' . $this->name . '.version', '1.0.0'),
            'description' => config('ai.mcp.servers.' . $this->name . '.description', ''),
            'tools'       => $this->listTools(),
        ];
    }

    /**
     * List available tools in MCP format
     */
    public function listTools(): array
    {
        $tools = [];

        foreach ($this->toolNames as $toolName) {
            if (ToolRegistry::has($toolName)) {
                $tool    = ToolRegistry::make($toolName);
                $tools[] = ToolAdapter::toMcpFormat($tool, $toolName);
            }
        }

        return $tools;
    }

    /**
     * Execute a tool
     */
    public function executeTool(string $toolName, array $parameters): array
    {
        if (! ToolRegistry::has($toolName)) {
            return [
                'success' => false,
                'error'   => "Tool '{$toolName}' not found",
            ];
        }

        try {
            $tool    = ToolRegistry::make($toolName);
            $request = new Request($parameters);
            $result  = $tool->handle($request);
            $payload = ToolAdapter::formatToolResult($result);

            if (! is_array($payload)) {
                return [
                    'success' => true,
                    'data'    => $payload,
                ];
            }

            return array_merge(['success' => (bool) ($payload['success'] ?? true)], $payload);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Get tool schema
     */
    public function getToolSchema(string $toolName): ?array
    {
        if (! ToolRegistry::has($toolName)) {
            return null;
        }

        $tool = ToolRegistry::make($toolName);

        return ToolAdapter::toMcpFormat($tool, $toolName)['inputSchema'] ?? null;
    }

    /**
     * Register this server with AiExtensionService
     */
    public static function register(): void
    {
        $config = config('ai.mcp');

        if (empty($config) || ! ($config['enabled'] ?? false)) {
            return;
        }

        foreach ($config['servers'] ?? [] as $name => $serverConfig) {
            $server = new static($name, $serverConfig['tools'] ?? []);

            app(\Beike\Ai\Services\AiExtensionService::class)->registerMcpServer($name, [
                'server' => $server,
                'config' => $serverConfig,
            ]);
        }
    }
}
