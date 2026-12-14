<?php

namespace Beike\Ai\Support;

use Beike\Ai\Services\AiExtensionService;

abstract class AiPluginBootstrap
{
    abstract public function pluginCode(): string;

    abstract public function registerAgents(AiExtensionService $ai): void;

    abstract public function registerTools(AiExtensionService $ai): void;

    /**
     * 插件可在此注册 Hook，例如：
     * - ai.tool_flow.tools：扩展写操作确认策略
     * - ai.intent_guard.numeric_routes：扩展纯数字输入路由
     * - ai.ui.scenes / ai.ui.navigation.features：扩展 UI
     */
    protected function registerHooks(): void {}

    final public function boot(): void
    {
        try {
            $ai = app(AiExtensionService::class);

            $this->registerAgents($ai);
            $this->registerTools($ai);
            $this->registerHooks();
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                "Failed to boot AI plugin: {$this->pluginCode()}",
                0,
                $e
            );
        }
    }
}
