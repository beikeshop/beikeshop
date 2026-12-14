<?php

namespace Beike\Ai\Providers;

use App\Events\Ai\CircuitTripped;
use App\Events\Ai\SessionCreated;
use App\Events\Ai\ToolRegistered;
use Beike\Ai\Services\AiCacheService;
use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\AiProviderConfigService;
use Beike\Ai\Services\AiProviderService;
use Beike\Ai\Services\AiSessionService;
use Beike\Ai\Services\PendingToolConfirmationService;
use Beike\Ai\Support\AiLangLoader;
use Beike\Ai\Support\CircuitBreaker;
use Beike\Ai\Support\ToolExecutionContext;
use Beike\Listeners\AuditConversationListener;
use Beike\Listeners\CacheToolSchemaListener;
use Beike\Listeners\FallbackProviderListener;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    protected $commands = [
        \Beike\Console\Commands\ApproveWorkflowCommand::class,
        \Beike\Ai\Console\Commands\MigrateMessagesCommand::class,
        \Beike\Console\Commands\McpStartCommand::class,
        \Beike\Console\Commands\McpKeyCommand::class,
    ];

    public function register(): void
    {
        // 配置文件已移到 config/ai.php，无需 mergeConfigFrom

        $this->registerSupportClasses();
        $this->registerServices();
        $this->registerLegacyBindings();

        // Register architecture service provider
        $this->app->register(AiArchitectureServiceProvider::class);
    }

    protected function registerSupportClasses(): void
    {
        $this->app->singleton(AiCacheService::class, function ($app) {
            return new AiCacheService;
        });

        $this->app->singleton(CircuitBreaker::class, function ($app) {
            $config = $app->make('config')->get('ai.circuit_breaker', []);

            return new CircuitBreaker($config);
        });

        $this->app->singleton(\Beike\Ai\Support\ToolPool::class, function ($app) {
            return new \Beike\Ai\Support\ToolPool($app->make(Container::class));
        });

        $this->app->singleton(ToolExecutionContext::class, function ($app) {
            return new ToolExecutionContext;
        });

        $this->app->singleton(PendingToolConfirmationService::class, function ($app) {
            return new PendingToolConfirmationService;
        });
    }

    protected function registerServices(): void
    {
        $this->app->singleton(AiExtensionService::class, function ($app) {
            return new AiExtensionService(
                $app->make(Container::class),
                $app->make(Repository::class),
                $app->make(Dispatcher::class),
                $app->make(AiCacheService::class)
            );
        });

        $this->app->singleton(AiSessionService::class, function ($app) {
            return new AiSessionService($app->make(AiCacheService::class));
        });

        $this->app->singleton(AiProviderService::class, function ($app) {
            return new AiProviderService(
                $app->make(CircuitBreaker::class),
                $app->make(AiCacheService::class)
            );
        });

        $this->app->singleton(AiProviderConfigService::class, function ($app) {
            return new AiProviderConfigService(
                $app->make(\Illuminate\Contracts\Cache\Repository::class)
            );
        });

        $this->app->singleton(AiLangLoader::class, function ($app) {
            return new AiLangLoader($app->make('translator'));
        });

        // Intent 识别
        $this->app->singleton(\Beike\Ai\Services\Intent\IntentGuardService::class);
        $this->app->singleton(\Beike\Ai\Services\Intent\IntentClassifier::class, function ($app) {
            return new \Beike\Ai\Services\Intent\LlmIntentClassifier(
                $app->make(\Beike\Ai\Services\AiExtensionService::class),
                $app->make(\Beike\Ai\Services\AiProviderService::class),
                $app->make(\Beike\Ai\Services\AiCacheService::class)
            );
        });

        // Router
        $this->app->singleton(\Beike\Ai\Services\Router\OutputFormatter::class);
        $this->app->singleton(\Beike\Ai\Services\Router\ToolRouter::class, function ($app) {
            return new \Beike\Ai\Services\Router\ToolRouter(
                $app->make(\Beike\Ai\Services\AiExtensionService::class),
                $app->make(\Beike\Ai\Services\Router\OutputFormatter::class)
            );
        });

        $this->app->alias(AiExtensionService::class, 'ai.extension');
    }

    protected function registerLegacyBindings(): void
    {
        // 接口已删除，直接使用 AiExtensionService
    }

    public function boot(): void
    {
        $this->commands($this->commands);

        $this->registerConfiguredProviders();
        $this->registerCompatibleGateway();
        $this->loadViews();
        $this->loadRoutes();
        $this->registerViewComponents();
        $this->registerEventListeners();
        $this->registerCoreAgents();
        $this->registerCoreTools();
        $this->registerServiceBindings();
        $this->registerMcpServers();
        $this->registerMcpRoutes();
        $this->injectMemoryIntoAgents();
        $this->registerAiLangExtensions();
    }

    protected function registerAiLangExtensions(): void
    {
        $this->app->booted(function () {
            if (! $this->app->bound('translator')) {
                return;
            }

            $this->app->make(AiLangLoader::class)->registerPluginExtensions();
        });
    }

    protected function registerConfiguredProviders(): void
    {
        try {
            $providers = $this->app->make(AiProviderConfigService::class)->getProviders();
        } catch (\Throwable) {
            return;
        }

        $config = $this->app->make(Repository::class);

        foreach ($providers as $key => $provider) {
            $driver = $provider['driver'] ?? 'openai';

            $config->set('ai.providers.' . $key, array_filter([
                'driver' => $driver,
                'key'    => $provider['api_key'] ?? '',
                'url'    => $provider['api_url'] ?? null,
            ], static fn ($value) => $value !== null));
        }
    }

    protected function injectMemoryIntoAgents(): void
    {
        $this->app->resolving(\Beike\Ai\Services\Agent\Agents\BaseAgent::class, function ($agent, $app) {
            if (method_exists($agent, 'setMemoryManager') && $app->bound(\Beike\Ai\Services\Memory\MemoryManager::class)) {
                $agent->setMemoryManager($app->make(\Beike\Ai\Services\Memory\MemoryManager::class));
            }
        });
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../View', 'ai');
    }

    protected function loadRoutes(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../Routes/admin.php');
    }

    protected function registerViewComponents(): void
    {
        Blade::component('ai-chat-widget', \Beike\Ai\View\Components\AiChatWidget::class);
    }

    protected function registerEventListeners(): void
    {
        $events = $this->app->make(Dispatcher::class);

        $events->listen(ToolRegistered::class, CacheToolSchemaListener::class);
        $events->listen(CircuitTripped::class, FallbackProviderListener::class);
        $events->listen(SessionCreated::class, AuditConversationListener::class);
        $events->listen(\App\Events\Ai\AgentTaskCompleted::class, \Beike\Listeners\AgentTaskCompletedListener::class);
    }

    protected function registerCoreAgents(): void
    {
        $ai = $this->app->make(AiExtensionService::class);
        $ai->registerAgent('admin', \Beike\Ai\Services\Agent\Agents\AdminAssistant::class);
        $ai->registerAgent('supervisor', \Beike\Ai\Services\Agent\Agents\SupervisorAgent::class);
        $ai->registerAgent('order-analysis', \Beike\Ai\Services\Agent\Agents\OrderAnalysisAgent::class);
        $ai->registerAgent('customer-insight', \Beike\Ai\Services\Agent\Agents\CustomerInsightAgent::class);
        $ai->registerAgent('product-catalog', \Beike\Ai\Services\Agent\Agents\ProductCatalogAgent::class);
        $ai->registerAgent('customer-service', \Beike\Ai\Services\Agent\Agents\CustomerServiceAgent::class);
    }

    protected function registerCoreTools(): void
    {
        $ai = $this->app->make(AiExtensionService::class);

        $productTools = [
            'product_list'         => \Beike\Ai\Services\Tool\Tools\Product\ProductListTool::class,
            'product_detail'       => \Beike\Ai\Services\Tool\Tools\Product\ProductDetailTool::class,
            'product_create'       => \Beike\Ai\Services\Tool\Tools\Product\ProductCreateTool::class,
            'product_update'       => \Beike\Ai\Services\Tool\Tools\Product\ProductUpdateTool::class,
            'product_delete'       => \Beike\Ai\Services\Tool\Tools\Product\ProductDeleteTool::class,
            'product_analytics'    => \Beike\Ai\Services\Tool\Tools\Product\ProductAnalyticsTool::class,
            'product_optimization' => \Beike\Ai\Services\Tool\Tools\Product\ProductOptimizationTool::class,
        ];

        foreach ($productTools as $name => $class) {
            $ai->registerTool($name, $class, 'product');
            $ai->addToolToAgent('product-catalog', $name);
            $ai->addToolToAgent('admin', $name);
        }
        $ai->registerTool('product_image_upload', \Beike\Ai\Services\Tool\Tools\Product\ProductImageUploadTool::class, 'product');

        // 订单分析工具
        $orderTools = [
            'order_query'           => \Beike\Ai\Services\Tool\Tools\Order\OrderQueryTool::class,
            'order_analytics'       => \Beike\Ai\Services\Tool\Tools\Order\OrderAnalyticsTool::class,
            'order_trend'           => \Beike\Ai\Services\Tool\Tools\Order\OrderTrendTool::class,
            'order_status_update'   => \Beike\Ai\Services\Tool\Tools\Order\OrderStatusUpdateTool::class,
        ];

        foreach ($orderTools as $name => $class) {
            $ai->registerTool($name, $class, 'order');
            $ai->addToolToAgent('order-analysis', $name);
            $ai->addToolToAgent('admin', $name);
        }

        // 客户洞察工具
        $customerTools = [
            'customer_query'      => \Beike\Ai\Services\Tool\Tools\Customer\CustomerQueryTool::class,
            'customer_create'     => \Beike\Ai\Services\Tool\Tools\Customer\CustomerCreateTool::class,
            'customer_update'     => \Beike\Ai\Services\Tool\Tools\Customer\CustomerUpdateTool::class,
            'customer_delete'     => \Beike\Ai\Services\Tool\Tools\Customer\CustomerDeleteTool::class,
            'customer_analytics'  => \Beike\Ai\Services\Tool\Tools\Customer\CustomerAnalyticsTool::class,
            'customer_behavior'   => \Beike\Ai\Services\Tool\Tools\Customer\CustomerBehaviorTool::class,
            'customer_wishlist'   => \Beike\Ai\Services\Tool\Tools\Customer\CustomerWishlistTool::class,
            'customer_rma'        => \Beike\Ai\Services\Tool\Tools\Customer\CustomerRmaTool::class,
            'refund_process'      => \Beike\Ai\Services\Tool\Tools\Customer\RefundProcessTool::class,
        ];

        foreach ($customerTools as $name => $class) {
            $ai->registerTool($name, $class, 'customer');
            $ai->addToolToAgent('customer-insight', $name);
            $ai->addToolToAgent('admin', $name);
        }
    }

    protected function registerServiceBindings(): void
    {
        $this->app->bind(
            \Beike\Admin\Services\Contracts\ProductServiceInterface::class,
            \Beike\Admin\Services\ProductService::class
        );
    }

    protected function registerMcpServers(): void
    {
        if (! config('ai.mcp.enabled', true)) {
            return;
        }

        \Beike\Ai\Services\Mcp\McpServer::register();
    }

    protected function registerMcpRoutes(): void
    {
        if (! config('ai.mcp.enabled', true)) {
            return;
        }

        $mcpRouteFile = __DIR__ . '/../Routes/mcp.php';
        if (file_exists($mcpRouteFile)) {
            $this->loadRoutesFrom($mcpRouteFile);
        }
    }

    /**
     * 注册 OpenAI 兼容 Gateway
     *
     * 原始 OpenAiGateway 使用 OpenAI Responses API（/responses 端点），
     * 但通义千问、智谱、Kimi 等 OpenAI 兼容 API 只支持 Chat Completions API
     * （/chat/completions 端点），且不支持 strict 参数。
     * 通过 AiManager::extend() 替换 openai driver 的创建逻辑，
     * 使用 OpenAiCompatibleGateway（走 Chat Completions API，兼容所有 OpenAI 兼容 API）。
     */
    protected function registerCompatibleGateway(): void
    {
        $this->app->resolving(\Laravel\Ai\AiManager::class, function ($manager, $app) {
            $manager->extend('openai', function ($app, $config) {
                return new \Laravel\Ai\Providers\OpenAiProvider(
                    new \Beike\Ai\Services\Gateway\OpenAiCompatibleGateway($app['events']),
                    $config,
                    $app->make(\Illuminate\Contracts\Events\Dispatcher::class)
                );
            });
        });
    }
}
