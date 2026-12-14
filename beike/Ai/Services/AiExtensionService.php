<?php

namespace Beike\Ai\Services;

use App\Events\Ai\PluginAgentRegistered;
use Beike\Ai\Services\Agent\Agents\BaseAgent;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Tool;

class AiExtensionService
{
    protected array $toolRegistrations = [];

    /**
     * Tool 类名到注册名的反向映射（toolName 契约单源）
     */
    protected array $toolClassToName = [];

    /**
     * 记录 Agent 场景到类名的注册映射（包含运行时注册）
     */
    protected array $agentRegistrations = [];

    /**
     * 记录 Tool 名称到分类的映射
     */
    protected array $toolCategoriesMap = [];

    protected array $agentTools = [];

    protected array $agentInstances = [];

    protected array $pluginRegistrations = [];

    protected array $mcpServers = [];

    public function __construct(
        protected Container $container,
        protected Repository $config,
        protected Dispatcher $events,
        protected AiCacheService $cache
    ) {}

    // ===== Agent 相关 =====

    public function agent(string $scene): Agent
    {
        $agent = $this->container->has("ai.agent.{$scene}")
            ? $this->container->make("ai.agent.{$scene}")
            : $this->resolveFromConfig($scene);

        if ($agent instanceof BaseAgent) {
            foreach ($this->getToolsForAgent($scene) as $toolName) {
                if ($this->hasTool($toolName)) {
                    $agent->addTool($this->tool($toolName));
                }
            }
        }

        return $agent;
    }

    public function hasAgent(string $scene): bool
    {
        return $this->container->has("ai.agent.{$scene}")
            || isset($this->agentRegistrations[$scene])
            || config("ai.scenes.{$scene}") !== null;
    }

    public function hasScene(string $scene): bool
    {
        return $this->hasAgent($scene);
    }

    public function getScenes(): array
    {
        return $this->scenes();
    }

    public function getAgentInfo(string $scene): ?array
    {
        if (! $this->hasAgent($scene)) {
            return null;
        }

        return [
            'scene'       => $scene,
            'class'       => $this->agentRegistrations[$scene] ?? config("ai.scenes.{$scene}.class", ''),
            'description' => '',
        ];
    }

    public function makeAgent(string $scene): BaseAgent
    {
        $agent = $this->agent($scene);

        if (! $agent instanceof BaseAgent) {
            throw new \RuntimeException("Agent for scene '{$scene}' is not a BaseAgent instance");
        }

        return $agent;
    }

    public function scenes(): array
    {
        $configScenes    = array_keys((array) config('ai.scenes', []));
        $runtimeScenes   = array_keys($this->agentRegistrations);
        $instancedScenes = array_keys($this->agentInstances);

        $scenes = array_values(array_unique(array_merge($configScenes, $runtimeScenes, $instancedScenes)));
        sort($scenes);

        return $scenes;
    }

    // ===== Tool 相关 =====

    public function tool(string $name): Tool
    {
        if (! isset($this->toolRegistrations[$name])) {
            throw new \InvalidArgumentException("Tool [{$name}] is not registered");
        }

        return app($this->toolRegistrations[$name]);
    }

    public function hasTool(string $name): bool
    {
        return isset($this->toolRegistrations[$name]);
    }

    public function searchTools(string $query): array
    {
        $results = [];

        foreach ($this->toolRegistrations as $name => $class) {
            if (stripos($name, $query) !== false || stripos($class, $query) !== false) {
                $results[$name] = app($class);
            }
        }

        return $results;
    }

    public function toolCategories(): array
    {
        $categories = [];

        foreach (array_keys($this->toolRegistrations) as $name) {
            $parts                   = explode('.', $name);
            $category                = $this->toolCategoriesMap[$name] ?? ($parts[0] ?? 'default');
            $categories[$category][] = $name;
        }

        ksort($categories);

        return $categories;
    }

    // ===== 注册相关 =====

    public function registerAgent(string $scene, string $class): void
    {
        $this->container->bind("ai.agent.{$scene}", $class);
        $this->agentRegistrations[$scene] = $class;
        $this->cache->forget('scenes');
        unset($this->agentInstances[$scene]);

        $this->events->dispatch(new \App\Events\Ai\AgentRegistered($scene, $class));
    }

    public function registerTool(string $name, string $class, ?string $category = null): void
    {
        if (! is_subclass_of($class, BaseTool::class)) {
            throw new \InvalidArgumentException("Tool class [{$class}] must extend BaseTool");
        }

        $this->toolRegistrations[$name]   = $class;
        $this->toolClassToName[$class]    = $name;

        if ($category !== null) {
            $this->toolCategoriesMap[$name] = $category;
        }

        $this->assertRegisteredToolNameMatches($name, $class);

        $this->cache->forget("tool_schema.{$name}");

        $this->events->dispatch(new \App\Events\Ai\ToolRegistered($name, $class, $category));
    }

    /**
     * 根据 Tool 类解析注册名（供 BaseTool::toolName 使用）
     */
    public function registeredNameForClass(string $class): ?string
    {
        return $this->toolClassToName[$class] ?? null;
    }

    /**
     * 清理所有 AI 相关缓存
     *
     * 用于配置变更、插件卸载等场景
     */
    public function flushCache(): void
    {
        $this->cache->forget('scenes');
        $this->pluginRegistrations = [];
    }

    /**
     * 清理特定 Agent 的缓存
     */
    public function flushAgentCache(string $scene): void
    {
        // Agent 实例不再缓存，此方法保留以保持接口兼容
    }

    /**
     * 清理特定 Tool 的缓存
     */
    public function flushToolCache(string $name): void
    {
        $this->cache->forget("tool_schema.{$name}");
    }

    public function addToolToAgent(string $scene, string $toolName): void
    {
        if (! isset($this->agentTools[$scene])) {
            $this->agentTools[$scene] = [];
        }

        if (! in_array($toolName, $this->agentTools[$scene], true)) {
            $this->agentTools[$scene][] = $toolName;
        }
    }

    public function getTools(): array
    {
        return $this->toolCategories();
    }

    public function getToolsForAgent(string $scene): array
    {
        return $this->agentTools[$scene] ?? [];
    }

    public function makeTool(string $name): \Beike\Ai\Services\Tool\Tools\BaseTool
    {
        return $this->tool($name);
    }

    // ===== 插件专用注册 =====

    public function registerPluginAgent(string $pluginCode, string $scene, string $agentClass): void
    {
        $key = "plugin.{$pluginCode}.agent.{$scene}";

        if ($this->isRegistered($key)) {
            return;
        }

        $this->container->bind("ai.agent.{$scene}", $agentClass);
        $this->agentRegistrations[$scene] = $agentClass;
        $this->markRegistered($key);

        $this->cache->forever("reg.{$key}", [
            'plugin' => $pluginCode,
            'scene'  => $scene,
            'class'  => $agentClass,
        ]);

        $this->events->dispatch(new PluginAgentRegistered($pluginCode, $scene, $agentClass));

    }

    public function registerPluginTool(string $pluginCode, string $name, string $class, ?string $category = null): void
    {
        $this->registerTool($name, $class, $category);
    }

    // ===== 查询相关 =====

    public function registerMcpServer(string $name, array $config): void
    {
        $this->mcpServers[$name] = $config;

        hook_action('ai.mcp.registered', ['name' => $name, 'config' => $config]);
    }

    public function getMcpServers(): array
    {
        return $this->mcpServers;
    }

    public function registerWidget(string $name, string $viewPath, array $assets = []): void
    {
        // Widget registration placeholder - handled by view system
    }

    /**
     * 获取所有已注册的 Agent 信息
     *
     * 返回结构化数组，用于控制台命令和 API 展示。
     */
    public function getRegisteredAgents(): array
    {
        $result = [];

        foreach ($this->scenes() as $scene) {
            $agent = null;

            try {
                $agent = $this->agent($scene);
            } catch (\Throwable $e) {
            }

            $agentClass = $this->agentRegistrations[$scene] ?? ($agent ? get_class($agent) : '');
            $result[]   = [
                'id'          => $scene,
                'name'        => $scene,
                'class'       => $agentClass,
                'description' => ($agent && method_exists($agent, 'description')) ? $agent->description() : '',
                'tools'       => ($agent && method_exists($agent, 'tools')) ? ($agent->tools() ?? []) : [],
            ];
        }

        return $result;
    }

    /**
     * 获取所有已注册的 Tool 信息
     *
     * 返回结构化数组，用于控制台命令和 API 展示。
     */
    public function getRegisteredTools(): array
    {
        $result = [];

        foreach ($this->toolRegistrations as $name => $class) {
            try {
                $instance = app($class);
                $result[] = [
                    'id'          => $name,
                    'name'        => $name,
                    'description' => method_exists($instance, 'description') ? $instance->description() : '',
                    'agent'       => $this->resolveToolAgent($name),
                ];
            } catch (\Throwable $e) {
                $result[] = [
                    'id'          => $name,
                    'name'        => $name,
                    'description' => $class,
                    'agent'       => $this->resolveToolAgent($name),
                ];
            }
        }

        return $result;
    }

    /**
     * 获取当前 Agent 可见工具的结构化描述
     */
    public function getVisibleToolsForAgent(Agent $agent): array
    {
        if (! method_exists($agent, 'tools')) {
            return [];
        }

        $result = [];

        foreach ($agent->tools() as $tool) {
            $class = is_object($tool) ? get_class($tool) : (is_string($tool) ? $tool : '');
            if ($class === '') {
                continue;
            }

            $name = $this->registeredNameForClass($class);
            if ($name === null && is_object($tool) && method_exists($tool, 'getToolName')) {
                $name = $tool->getToolName();
            }
            if ($name === null) {
                $name = class_basename($class);
            }

            $result[$name] = [
                'name'        => $name,
                'description' => is_object($tool) && method_exists($tool, 'description')
                    ? (string) $tool->description()
                    : '',
                'class'       => $class,
                'category'    => $this->toolCategoriesMap[$name] ?? $this->inferCategoryFromToolName($name),
            ];
        }

        return array_values($result);
    }

    /**
     * 生成注入给 Agent 的工具清单说明
     */
    public function buildAgentToolInstructions(Agent $agent): string
    {
        $tools = $this->getVisibleToolsForAgent($agent);

        if ($tools === []) {
            return '【当前可用工具】当前场景没有可用工具。用户如果询问你有哪些工具或能力，请直接说明当前没有可调用工具，不要误调用业务工具。';
        }

        $lines = [
            '【当前可用工具】下面是你当前场景可以调用的工具清单。',
            '当用户询问“你有哪些 tools / 工具 / 能力”时，必须优先根据这份清单直接回答，不要为了回答工具清单问题去调用商品、订单、客户等业务工具。',
        ];

        foreach ($tools as $tool) {
            $description = trim((string) ($tool['description'] ?? ''));
            $lines[]     = sprintf('- %s：%s', $tool['name'], $description !== '' ? $description : '暂无说明');
        }

        return implode("\n", $lines);
    }

    /**
     * 获取工具注册的原始映射（名称 => 类名）
     *
     * 用于向后兼容 ToolRegistry 等旧代码。
     */
    public function getToolRegistrations(): array
    {
        return $this->toolRegistrations;
    }

    /**
     * 解析工具所属的 Agent 场景
     */
    protected function resolveToolAgent(string $toolName): string
    {
        $matches = [];

        foreach ($this->agentTools as $scene => $tools) {
            if (in_array($toolName, $tools, true)) {
                $matches[] = $scene;
            }
        }

        if ($matches === []) {
            return 'global';
        }

        $fallbackAgents = ['admin', 'supervisor'];

        foreach ($matches as $scene) {
            if (! in_array($scene, $fallbackAgents, true)) {
                return $scene;
            }
        }

        return $matches[0];
    }

    protected function resolveRegisteredToolNameByClass(string $class): ?string
    {
        return $this->registeredNameForClass($class);
    }

    protected function assertRegisteredToolNameMatches(string $name, string $class): void
    {
        $reflection     = new \ReflectionClass($class);
        $toolNameMethod = $reflection->getMethod('toolName');

        if ($toolNameMethod->getDeclaringClass()->getName() === BaseTool::class) {
            return;
        }

        try {
            $resolvedName = $this->container->make($class)->getToolName();
        } catch (\Throwable $exception) {
            if (app()->environment('testing')) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Tool [%s] overrides toolName() but could not be instantiated for validation: %s',
                        $class,
                        $exception->getMessage()
                    ),
                    previous: $exception
                );
            }

            Log::warning('Skipped toolName validation because tool could not be instantiated.', [
                'tool_class' => $class,
                'registered' => $name,
                'error'      => $exception->getMessage(),
            ]);

            return;
        }

        if ($resolvedName !== $name) {
            unset($this->toolRegistrations[$name], $this->toolClassToName[$class]);

            $this->assertToolNameMatchesRegistration($name, $class, $resolvedName);
        }
    }

    protected function assertToolNameMatchesRegistration(string $name, string $class, string $resolvedName): void
    {
        $message = sprintf(
            'Tool [%s] is registered as [%s] but toolName() resolves to [%s].',
            $class,
            $name,
            $resolvedName
        );

        if (app()->environment('testing')) {
            throw new \InvalidArgumentException($message);
        }

        Log::warning($message);
    }

    protected function inferCategoryFromToolName(string $name): string
    {
        if (isset($this->toolCategoriesMap[$name])) {
            return $this->toolCategoriesMap[$name];
        }

        if (str_contains($name, '.')) {
            return explode('.', $name)[0];
        }

        if (str_contains($name, '_')) {
            return explode('_', $name)[0];
        }

        return 'default';
    }

    // ===== 内部方法 =====

    protected function resolveFromConfig(string $scene): Agent
    {
        $config = config("ai.scenes.{$scene}");

        if ($config === null) {
            throw new \InvalidArgumentException("Agent scene [{$scene}] is not configured");
        }

        if (is_string($config)) {
            return $this->container->make($config);
        }

        if (is_array($config) && isset($config['class'])) {
            return $this->container->make($config['class']);
        }

        throw new \InvalidArgumentException("Invalid configuration for agent scene [{$scene}]");
    }

    protected function isRegistered(string $key): bool
    {
        return isset($this->pluginRegistrations[$key]);
    }

    protected function markRegistered(string $key): void
    {
        $this->pluginRegistrations[$key] = true;
    }
}
