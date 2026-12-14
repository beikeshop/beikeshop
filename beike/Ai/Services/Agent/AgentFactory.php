<?php

namespace Beike\Ai\Services\Agent;

use Beike\Ai\Services\Agent\Agents\BaseAgent;
use Beike\Ai\Services\AiExtensionService;

/**
 * Agent 工厂 - 委托给 AiExtensionService 的便捷 Facade
 */
class AgentFactory
{
    protected static ?AiExtensionService $extensionService = null;

    protected static function extensionService(): AiExtensionService
    {
        if (static::$extensionService === null) {
            static::$extensionService = app(AiExtensionService::class);
        }

        return static::$extensionService;
    }

    public static function register(string $scene, string $agentClass): void
    {
        static::extensionService()->registerAgent($scene, $agentClass);
    }

    public static function addToolToScene(string $scene, string $toolName): void
    {
        static::extensionService()->addToolToAgent($scene, $toolName);
    }

    public static function make(string $scene): BaseAgent
    {
        $scene = hook_filter('ai.agent.resolve_scene', $scene);

        $agent = static::extensionService()->agent($scene);

        hook_action('ai.agent.created', [
            'scene' => $scene,
            'agent' => $agent,
        ]);

        return $agent;
    }

    public static function getScenes(): array
    {
        return static::extensionService()->scenes();
    }

    public static function hasScene(string $scene): bool
    {
        return static::extensionService()->hasAgent($scene);
    }

    public static function info(string $scene): ?array
    {
        if (! static::extensionService()->hasAgent($scene)) {
            return null;
        }

        return [
            'scene'       => $scene,
            'class'       => config("ai.scenes.{$scene}.class", ''),
            'description' => '',
        ];
    }

    public static function getToolsForScene(string $scene): array
    {
        return [];
    }
}
