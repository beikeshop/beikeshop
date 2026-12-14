<?php

namespace Beike\Ai\Providers;

use Beike\Ai\Services\Alert\AlertManager;
use Beike\Ai\Services\Memory\ConversationMemory;
use Beike\Ai\Services\Memory\MemoryManager;
use Beike\Ai\Services\Memory\SessionMemoryStrategy;
use Beike\Ai\Services\Memory\VectorMemoryStrategy;
use Beike\Ai\Services\Metric\MetricsCollector;
use Beike\Ai\Services\Quota\QuotaManager;
use Beike\Ai\Services\Security\AuditLogger;
use Beike\Ai\Services\Security\PIIHandler;
use Beike\Ai\Services\Tracing\Tracer;
use Beike\Ai\Services\Workflow\AgentOrchestrator;
use Illuminate\Support\ServiceProvider;

/**
 * AI 架构服务提供者
 * 注册所有新增的架构服务
 */
class AiArchitectureServiceProvider extends ServiceProvider
{
    /**
     * 注册服务
     */
    public function register(): void
    {
        $this->registerOrchestrator();
        $this->registerMemory();
        $this->registerTracing();
        $this->registerMetrics();
        $this->registerSecurity();
        $this->registerQuota();
        $this->registerAlerts();
    }

    /**
     * 注册编排器
     */
    protected function registerOrchestrator(): void
    {
        $this->app->singleton(AgentOrchestrator::class);
    }

    /**
     * 注册记忆管理
     */
    protected function registerMemory(): void
    {
        // Use bind (not singleton) so session_id() is evaluated at resolution time
        // This prevents all requests sharing the first session_id from boot
        $this->app->bind(MemoryManager::class, function ($app) {
            $sessionId = session_id() ?: 'cli-' . getmypid() . '-' . time();
            $manager   = new MemoryManager($sessionId);

            $manager->registerStrategy('conversation', new ConversationMemory(
                maxMessages: (int) config('ai.memory.max_messages', 50),
                cachePrefix: (string) config('ai.memory.cache_prefix', 'ai_memory_conversation_'),
                cacheTtl: (int) config('ai.memory.cache_ttl', 604800),
                cacheStore: (string) config('ai.cache_store', 'redis'),
            ));

            $manager->registerStrategy('session', new SessionMemoryStrategy);

            if (config('ai.memory.vector_enabled', false)) {
                $manager->registerStrategy('vector', new VectorMemoryStrategy(
                    $app->make(\Beike\Ai\Services\AiExtensionService::class)
                ));
            }

            $defaultStrategy = (string) config('ai.memory.default_strategy', 'conversation');
            if (in_array($defaultStrategy, $manager->getAvailableStrategies(), true)) {
                $manager->setDefaultStrategy($defaultStrategy);
            }

            return $manager;
        });
    }

    /**
     * 注册追踪
     */
    protected function registerTracing(): void
    {
        $this->app->singleton(Tracer::class, function () {
            $tracer = new Tracer;

            // 根据配置决定是否启用
            if (! config('ai.tracing.enabled', true)) {
                $tracer->disable();
            }

            return $tracer;
        });
    }

    /**
     * 注册指标收集
     */
    protected function registerMetrics(): void
    {
        $this->app->singleton(MetricsCollector::class, function () {
            $collector = new MetricsCollector('ai');

            // 根据配置决定是否启用
            if (! config('ai.metrics.enabled', true)) {
                $collector->disable();
            }

            return $collector;
        });
    }

    /**
     * 注册安全服务
     */
    protected function registerSecurity(): void
    {
        $this->app->singleton(PIIHandler::class);
        $this->app->singleton(AuditLogger::class);
    }

    /**
     * 注册配额管理
     */
    protected function registerQuota(): void
    {
        $this->app->singleton(QuotaManager::class, function () {
            return new QuotaManager(config('ai.quota', []));
        });
    }

    /**
     * 注册告警管理
     */
    protected function registerAlerts(): void
    {
        $this->app->singleton(AlertManager::class);
    }

    /**
     * 启动服务
     */
    public function boot(): void
    {
        // 发布配置文件
        $this->publishes([
            __DIR__ . '/../Config/ai-architecture.php' => config_path('ai-architecture.php'),
        ], 'ai-config');

        // 注册 Artisan 命令
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Beike\Console\Commands\AiAgentListCommand::class,
                \Beike\Console\Commands\AiToolListCommand::class,
                \Beike\Console\Commands\ExpireSessionsCommand::class,
            ]);
        }
    }
}
