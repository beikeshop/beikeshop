<?php

namespace Beike\Ai\Support;

class ToolExecutionContext
{
    protected array $context = [];

    public function set(array $context): void
    {
        $this->context = $context;
    }

    public function merge(array $context): void
    {
        $this->context = array_merge($this->context, $context);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->context[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->context);
    }

    /**
     * MCP 工具白名单：null=全部允许，[]=全部禁止，非空数组=仅允许列表内工具。
     */
    public function mcpAllowedTools(): ?array
    {
        if (! $this->has('mcp_allowed_tools')) {
            return null;
        }

        return $this->context['mcp_allowed_tools'];
    }

    public function all(): array
    {
        return $this->context;
    }

    public function clear(): void
    {
        $this->context = [];
    }
}
