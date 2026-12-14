<?php

/**
 * BeikeShop AI Agent 辅助函数（代理层）
 *
 * 这些函数保持向后兼容，内部委托给 AiExtensionService。
 * 新代码应直接注入 AiExtensionService。
 */

use Beike\Ai\Services\AiExtensionService;

if (! function_exists('ai_register_tool')) {
    function ai_register_tool(string $name, string $class, ?string $category = null): void
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        $service->registerTool($name, $class, $category ?? 'default');
    }
}

if (! function_exists('ai_register_agent')) {
    function ai_register_agent(string $scene, string $agentClass): void
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        $service->registerAgent($scene, $agentClass);
    }
}

if (! function_exists('ai_add_tool_to_agent')) {
    function ai_add_tool_to_agent(string $scene, string $toolName): void
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        $service->addToolToAgent($scene, $toolName);
    }
}

if (! function_exists('ai_agent')) {
    function ai_agent(?string $scene = null): \Laravel\Ai\Contracts\Agent
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        return $service->agent($scene ?? 'default');
    }
}

if (! function_exists('ai_has_agent')) {
    function ai_has_agent(string $scene): bool
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        return $service->hasAgent($scene);
    }
}

if (! function_exists('ai_agent_scenes')) {
    function ai_agent_scenes(): array
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        return $service->scenes();
    }
}

if (! function_exists('ai_tool')) {
    function ai_tool(string $name): \Laravel\Ai\Contracts\Tool
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        return $service->tool($name);
    }
}

if (! function_exists('ai_has_tool')) {
    function ai_has_tool(string $name): bool
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        return $service->hasTool($name);
    }
}

if (! function_exists('ai_search_tools')) {
    function ai_search_tools(string $keyword): array
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        return $service->searchTools($keyword);
    }
}

if (! function_exists('ai_tool_categories')) {
    function ai_tool_categories(): array
    {
        static $service = null;
        $service ??= app(AiExtensionService::class);

        return $service->toolCategories();
    }
}

if (! function_exists('ai_enhance_instructions')) {
    function ai_enhance_instructions(string $scene, string $additionalContext): string
    {
        return hook_filter("ai.agent.{$scene}.instructions", $additionalContext);
    }
}
