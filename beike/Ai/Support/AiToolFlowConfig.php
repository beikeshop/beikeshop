<?php

namespace Beike\Ai\Support;

class AiToolFlowConfig
{
    /**
     * 合并 core 配置与插件扩展的 tool_flow.tools。
     *
     * 插件通过 hook_filter('ai.tool_flow.tools', $tools) 注册写操作确认策略。
     */
    public static function tools(): array
    {
        $tools = (array) config('ai.tool_flow.tools', []);

        if (! self::hooksAvailable()) {
            return $tools;
        }

        return hook_filter('ai.tool_flow.tools', $tools);
    }

    private static function hooksAvailable(): bool
    {
        if (! function_exists('hook_filter')) {
            return false;
        }

        try {
            return \Illuminate\Support\Facades\Facade::getFacadeRoot() !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function defaultTtl(): int
    {
        return (int) config('ai.tool_flow.default_ttl', 600);
    }

    /**
     * @return array<string, bool>
     */
    public static function operationConfirmation(): array
    {
        return (array) config('ai.tool_flow.operation_confirmation', []);
    }

    public static function confirmationStorage(): string
    {
        $mode = strtolower((string) config('ai.tool_flow.confirmation_storage', 'cache'));

        return in_array($mode, ['cache', 'legacy'], true) ? $mode : 'cache';
    }

    public static function usesLegacyConfirmationStorage(): bool
    {
        return self::confirmationStorage() === 'legacy';
    }

    /**
     * 工具是否属于需 HITL 确认的写操作（create/update/delete/optimize 等）。
     */
    public static function isWriteTool(?string $toolName): bool
    {
        $toolName = trim((string) $toolName);
        if ($toolName === '') {
            return false;
        }

        $tools = self::tools();
        $entry = $tools[$toolName] ?? null;
        if (! is_array($entry)) {
            return false;
        }

        $operation = strtolower(trim((string) ($entry['operation'] ?? '')));
        if ($operation === '') {
            return false;
        }

        return (bool) (self::operationConfirmation()[$operation] ?? false);
    }
}
