<?php

namespace Beike\Ai\Services\Agent\Agents;

use Beike\Ai\Services\Memory\ContextWindowManager;
use Beike\Ai\Services\Memory\MemoryManager;
use Beike\Ai\Support\AiPermissionChecker;
use Beike\Models\AdminUser;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent as AgentContract;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Stringable;

abstract class BaseAgent implements AgentContract, Conversational, HasTools
{
    use Promptable {
        prompt as traitPrompt;
        stream as traitStream;
    }
    use RemembersConversations {
        messages as traitMessages;
    }

    /**
     * 动态添加的扩展工具
     */
    protected array $extensionTools = [];

    /**
     * 权限检查器
     */
    protected ?AiPermissionChecker $permissionChecker = null;

    /**
     * 记忆管理器（可选）
     */
    protected ?MemoryManager $memoryManager = null;

    /**
     * 系统提示词前缀（用于动态修改回复风格等）
     */
    protected string $instructionsPrefix = '';

    /**
     * 待注入的意图上下文（从控制器传入，避免重复推理）
     */
    protected ?array $intentContext = null;

    /**
     * Markdown 提示词文件路径（相对于 beike/AI/Prompts/Agents/）
     */
    protected ?string $promptFile = null;

    /**
     * 设置记忆管理器
     */
    public function setMemoryManager(MemoryManager $manager): static
    {
        $this->memoryManager = $manager;

        return $this;
    }

    /**
     * Agent 描述（用于文档和路由）
     */
    abstract public function description(): string;

    /**
     * 系统提示词/指令
     */
    public function instructions(): Stringable|string
    {
        $file = $this->getPromptFilePath();

        if ($file) {
            $instructions = $this->loadPromptFromMarkdown($file);
        } else {
            $instructions = '你是 BeikeShop 电商管理助手。';
        }

        $instructions = (string) hook_filter(
            "ai.agent.{$this->getScene()}.instructions",
            (string) $instructions
        );

        // 将记忆上下文注入到系统提示词中（而非用户消息）
        $memoryContext = $this->buildMemoryContext();
        if ($memoryContext !== '') {
            $instructions .= "\n\n" . $memoryContext;
        }

        // 注入意图上下文（从控制器传入，避免重复推理）
        if ($this->intentContext !== null) {
            $intentText = sprintf(
                "\n\n[当前意图上下文] 意图: %s, 置信度: %.2f, 推荐工具: %s, 参数: %s",
                $this->intentContext['intent']     ?? 'unknown',
                $this->intentContext['confidence'] ?? 0,
                $this->intentContext['tool_name']  ?? '无',
                json_encode($this->intentContext['parameters'] ?? [], JSON_UNESCAPED_UNICODE)
            );
            $instructions .= $intentText;
        }

        if ($this->instructionsPrefix !== '') {
            return $this->instructionsPrefix . "\n\n" . $instructions;
        }

        return $instructions;
    }

    /**
     * 动态设置系统提示词前缀
     */
    public function setInstructionsPrefix(string $prefix): static
    {
        $this->instructionsPrefix = $prefix;

        return $this;
    }

    /**
     * 设置意图上下文（从控制器传入，避免重复推理）
     */
    public function setIntentContext(?array $context): static
    {
        $this->intentContext = $context;

        return $this;
    }

    /**
     * 获取当前意图上下文
     */
    public function getIntentContext(): ?array
    {
        return $this->intentContext;
    }

    /**
     * 调用 agent 提示（带记忆存储）
     */
    public function prompt(
        string $prompt,
        array $attachments = [],
        Lab|array|string|null $provider = null,
        ?string $model = null,
        ?int $timeout = null,
    ): AgentResponse {
        $this->checkAgentAccess();

        $response = $this->traitPrompt($prompt, $attachments, $provider, $model, $timeout);

        $this->storeMemory($prompt, $response);

        return $response;
    }

    /**
     * 流式调用 agent（带记忆存储）
     */
    public function stream(
        string $prompt,
        array $attachments = [],
        Lab|array|string|null $provider = null,
        ?string $model = null,
        ?int $timeout = null,
    ): StreamableAgentResponse {
        $this->checkAgentAccess();

        $streamable = $this->traitStream($prompt, $attachments, $provider, $model, $timeout);

        $streamable->then(function ($response) use ($prompt): void {
            $this->storeMemory($prompt, $response);
        });

        return $streamable;
    }

    /**
     * 最大对话历史消息数（覆盖 RemembersConversations 的硬编码 100）
     */
    protected function maxConversationMessages(): int
    {
        return (int) config('ai.chat.max_history', 50);
    }

    /**
     * 获取对话历史消息（带上下文窗口裁剪）
     */
    public function messages(): iterable
    {
        $conversationId = method_exists($this, 'currentConversation') ? $this->currentConversation() : null;

        $messages = $this->traitMessages();

        \Illuminate\Support\Facades\Log::info('BaseAgent::messages() called', [
            'scene'              => method_exists($this, 'getScene') ? $this->getScene() : 'unknown',
            'conversationId'     => $conversationId,
            'traitMessagesCount' => count(is_iterable($messages) ? iterator_to_array($messages) : []),
        ]);

        if (empty($messages)) {
            return $messages;
        }

        // 对历史工具结果添加时效性警告，防止 AI 直接复用旧数据而不重新调用工具
        $messages = $this->markStaleToolResults($messages);

        try {
            $arrayMessages = [];
            foreach ($messages as $msg) {
                $arrayMessages[] = [
                    'role'    => $msg->role->value ?? $msg->role,
                    'content' => $msg->content     ?? '',
                ];
            }

            $manager = new ContextWindowManager;
            if (! $manager->needsPruning($arrayMessages)) {
                return $messages;
            }

            $pruned = $manager->pruneContext($arrayMessages);

            return array_map(function (array $item) {
                return new \Laravel\Ai\Messages\Message(
                    $item['role'],
                    $item['content']
                );
            }, $pruned);
        } catch (\Throwable $e) {
            // 裁剪失败时返回原始消息，不阻断主流程
            return $messages;
        }
    }

    /**
     * 对历史消息中的工具结果添加时效性警告
     *
     * AI 模型看到对话历史中已有工具结果时，倾向于直接复用旧数据而不重新调用工具。
     * 在 ToolResultMessage 的 result 前添加警告，提示模型这些是历史快照数据，
     * 查询商品字段时应重新调用工具获取最新值。
     */
    protected function markStaleToolResults(iterable $messages): array
    {
        $result = [];
        foreach ($messages as $message) {
            if ($message instanceof \Laravel\Ai\Messages\ToolResultMessage) {
                $staleResults = $message->toolResults->map(function ($toolResult) {
                    $result = $toolResult->result;
                    if (is_string($result) && str_starts_with($result, '{')) {
                        $data = json_decode($result, true);
                        if (is_array($data)) {
                            $data['_stale_warning'] = '此数据为历史快照，可能已过期。查询商品字段值时必须重新调用工具获取最新数据，禁止直接使用此结果中的字段值。但商品ID等标识符仍可提取用于后续工具调用。';
                            $result                 = json_encode($data, JSON_UNESCAPED_UNICODE);
                        }
                    }

                    return new \Laravel\Ai\Responses\Data\ToolResult(
                        id: $toolResult->id,
                        name: $toolResult->name,
                        arguments: $toolResult->arguments,
                        result: $result,
                        resultId: $toolResult->resultId,
                    );
                });
                $result[] = new \Laravel\Ai\Messages\ToolResultMessage($staleResults);
            } else {
                $result[] = $message;
            }
        }

        return $result;
    }

    /**
     * 构建记忆上下文，用于注入到系统提示词中
     *
     * 仅补充长期记忆（非当前对话），避免与 RemembersConversations 的对话历史重复。
     */
    protected function buildMemoryContext(): string
    {
        if (! $this->memoryManager) {
            return '';
        }

        try {
            $memories = $this->memoryManager->retrieve('', 5);

            if (empty($memories)) {
                return '';
            }

            $summary = $this->memoryManager->summarize($memories);

            return "## 相关历史上下文\n" . $summary;
        } catch (\Throwable $e) {
            // 记忆获取失败不应阻断主流程
            return '';
        }
    }

    /**
     * 将对话结果存储到记忆
     */
    protected function storeMemory(string $prompt, AgentResponse $response): void
    {
        if (! $this->memoryManager) {
            return;
        }

        try {
            $responseContent = method_exists($response, 'toString')
                ? $response->toString()
                : (string) $response;

            $this->memoryManager->store('conversation', [
                'prompt'   => $prompt,
                'response' => $responseContent,
            ], [
                'scene'     => $this->getScene(),
                'timestamp' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            // Memory storage should never break the agent flow
        }
    }

    /**
     * 获取提示词文件路径
     */
    protected function getPromptFilePath(): ?string
    {
        return $this->promptFile;
    }

    /**
     * 从 Markdown 文件加载提示词
     *
     * @throws \RuntimeException
     */
    protected function loadPromptFromMarkdown(string $relativePath): string
    {
        $path       = null;
        $candidates = [];

        if ($this->isAbsolutePath($relativePath)) {
            $candidates[] = $relativePath;
        }

        $candidates[] = base_path($relativePath);
        $candidates[] = dirname(__DIR__, 3) . "/Prompts/Agents/{$relativePath}";

        foreach (array_unique($candidates) as $candidate) {
            if (file_exists($candidate)) {
                $path = $candidate;

                break;
            }
        }

        if ($path === null) {
            throw new \RuntimeException("Agent prompt file not found: {$relativePath}");
        }

        $content = file_get_contents($path);

        if ($content === false) {
            throw new \RuntimeException("Failed to read prompt file: {$path}");
        }

        return $content;
    }

    protected function isAbsolutePath(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        return str_starts_with($path, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1;
    }

    /**
     * 工具列表（默认空）
     */
    public function tools(): array
    {
        $tools = $this->getCoreTools();

        // 将类名字符串转换为实例
        $tools = array_map(function ($tool) {
            if (is_string($tool) && class_exists($tool)) {
                return app($tool);
            }

            return $tool;
        }, $tools);

        // 合并扩展工具
        $tools = array_merge($tools, $this->extensionTools);

        // 按类名去重（防止核心工具被重复添加到 extensionTools 后产生重复）
        $seen   = [];
        $unique = [];
        foreach ($tools as $tool) {
            $class = is_object($tool) ? get_class($tool) : (is_string($tool) ? $tool : null);
            if ($class && ! isset($seen[$class])) {
                $seen[$class]  = true;
                $unique[]      = $tool;
            }
        }
        $tools = $unique;

        // 根据权限过滤工具
        $tools = $this->filterToolsByPermission($tools);

        // 允许通过 Hook 修改工具列表
        return hook_filter("ai.agent.{$this->getScene()}.tools", $tools, $this);
    }

    /**
     * 快捷提问定义
     *
     * @return array<int, array<string, mixed>>
     */
    public function quickPrompts(): array
    {
        return [];
    }

    /**
     * 获取核心工具列表
     */
    protected function getCoreTools(): array
    {
        return [];
    }

    /**
     * 添加扩展工具
     */
    public function addTool(object $tool): self
    {
        foreach ($this->extensionTools as $existingTool) {
            if (get_class($existingTool) === get_class($tool)) {
                return $this;
            }
        }

        $this->extensionTools[] = $tool;

        return $this;
    }

    /**
     * 获取场景标识
     */
    abstract public function getScene(): string;

    /**
     * 获取配置的 AI 提供商（优先系统设置，回退默认）
     */
    public function provider(): ?string
    {
        $configured = trim((string) system_setting('base.ai_provider', ''));
        if ($configured !== '') {
            return $configured;
        }

        $default = trim((string) config('ai.default', ''));

        return $default !== '' ? $default : null;
    }

    /**
     * 获取配置的 AI 模型（优先系统设置）
     */
    public function model(): ?string
    {
        $model = trim((string) system_setting('base.ai_model', ''));
        if ($model === '') {
            return null;
        }

        // 尝试从配置服务规范化模型名
        if (app()->bound(\Beike\Ai\Services\AiProviderConfigService::class)) {
            $providerKey = $this->provider();
            if ($providerKey) {
                $model = app(\Beike\Ai\Services\AiProviderConfigService::class)
                    ->normalizeProviderModel($providerKey, $model);
            }
        }

        return $model !== '' ? $model : null;
    }

    /**
     * 获取当前用户
     */
    protected function getCurrentUser(): ?AdminUser
    {
        return current_user();
    }

    /**
     * 获取权限检查器
     */
    protected function getPermissionChecker(): AiPermissionChecker
    {
        if (! $this->permissionChecker) {
            $this->permissionChecker = app(AiPermissionChecker::class);
        }

        return $this->permissionChecker;
    }

    /**
     * 检查 Agent 访问权限
     *
     * @throws \RuntimeException
     */
    protected function checkAgentAccess(): void
    {
        $user    = $this->getCurrentUser();
        $checker = $this->getPermissionChecker();

        $checker->requireAgentAccess($user, $this->getScene());
    }

    /**
     * 根据权限过滤工具
     */
    protected function filterToolsByPermission(array $tools): array
    {
        $user = $this->getCurrentUser();

        if (! $user) {
            return [];
        }

        // Root 用户可以访问所有工具
        if ($user->is_root) {
            return $tools;
        }

        $checker = $this->getPermissionChecker();

        return array_filter($tools, function ($tool) use ($checker, $user) {
            $toolName = $this->getToolPermissionName($tool);

            return $checker->canExecuteTool($user, $toolName);
        });
    }

    /**
     * 获取工具的权限名称
     */
    protected function getToolPermissionName(object $tool): string
    {
        // 如果工具有定义权限名称，使用它
        if (method_exists($tool, 'getPermissionName')) {
            return $tool->getPermissionName();
        }

        // 否则根据类名推断
        $className = get_class($tool);
        $baseName  = class_basename($className);

        // 例如: ProductListTool -> product_read
        // ProductCreateTool -> product_write
        // ProductDeleteTool -> product_delete
        if (str_contains($baseName, 'List') || str_contains($baseName, 'Detail') || str_contains($baseName, 'Query')) {
            $action = 'read';
        } elseif (str_contains($baseName, 'Create') || str_contains($baseName, 'Update')) {
            $action = 'write';
        } elseif (str_contains($baseName, 'Delete')) {
            $action = 'delete';
        } else {
            $action = 'read';
        }

        // 提取资源名称
        $resource = strtolower(str_replace(['List', 'Detail', 'Create', 'Update', 'Delete', 'Query', 'Tool'], '', $baseName));

        return "{$resource}_{$action}";
    }
}
