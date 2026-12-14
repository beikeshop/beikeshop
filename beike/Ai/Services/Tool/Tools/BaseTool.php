<?php

namespace Beike\Ai\Services\Tool\Tools;

use Beike\Ai\Models\AiMcpApiKey;
use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\PendingToolConfirmationService;
use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Support\AiFieldLabels;
use Beike\Ai\Support\AiPermissionChecker;
use Beike\Ai\Support\AiToolFlowConfig;
use Beike\Ai\Support\ToolExecutionContext;
use Beike\Models\AdminUser;
use Illuminate\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool as ToolContract;
use Laravel\Ai\Tools\Request;
use Stringable;

abstract class BaseTool implements ToolContract
{
    /**
     * 最大返回结果数
     */
    protected int $maxResults = 50;

    /**
     * 最大输出长度
     */
    protected int $maxOutputLength = 4000;

    /**
     * 工具所需的权限名称
     * 子类可以覆盖此属性来定义自己的权限
     */
    protected ?string $requiredPermission = null;

    /**
     * 权限检查器
     */
    protected ?AiPermissionChecker $permissionChecker = null;

    /**
     * 当前权限检查所用输入
     */
    protected array $permissionInput = [];

    /**
     * 已编译的敏感字段规则缓存
     */
    protected ?array $compiledSensitiveRules = null;

    /**
     * 工具描述
     */
    abstract public function description(): string;

    /**
     * 参数 Schema
     */
    abstract public function schema($schema): array;

    /**
     * 处理逻辑 — 由子类实现
     */
    abstract protected function doHandle(array $input): mixed;

    /**
     * Interface entry point — delegates to execute()
     */
    final public function handle(Request $request): Stringable|string
    {
        return $this->execute($request->all());
    }

    /**
     * Template method: permission check → safe execution → doHandle
     */
    final public function execute(array $input): mixed
    {
        $this->permissionInput = $input;
        $this->checkPermission($input);

        if ($preValidationResponse = $this->validateBeforeConfirmation($input)) {
            return $preValidationResponse;
        }

        if ($confirmationResponse = $this->interceptConfirmation($input)) {
            return $confirmationResponse;
        }

        return $this->executeSafely(fn () => $this->doHandle($input));
    }

    /**
     * 在进入确认闭环前做业务前置校验。
     * 返回字符串响应则会提前结束本次执行；返回 null 则继续流程。
     */
    protected function validateBeforeConfirmation(array $input): ?string
    {
        $hasConfirmationContext = isset($input['__confirmation_id']) || isset($input['__confirmation_action']);
        if ($hasConfirmationContext || (($input['__confirmation_bypass'] ?? false) === true)) {
            return null;
        }

        return $this->preConfirmationValidation($input);
    }

    /**
     * 子类可覆盖该钩子实现“确认前业务校验”，例如目标数据是否存在。
     */
    protected function preConfirmationValidation(array $input): ?string
    {
        return null;
    }

    /**
     * 获取当前场景
     */
    protected function getScene(): string
    {
        return 'admin';
    }

    /**
     * 获取当前管理员 ID
     */
    protected function getCurrentAdminId(): int
    {
        return auth()->guard('admin')->id() ?? 0;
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
     * 获取工具的权限名称
     * 子类可以覆盖此方法来定义自己的权限名称
     */
    public function getPermissionName(): string
    {
        if ($this->requiredPermission) {
            return $this->requiredPermission;
        }

        // 根据类名自动推断权限名称
        $className = get_class($this);
        $baseName  = class_basename($className);

        // 推断操作类型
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

    /**
     * 根据当前输入解析权限名称
     */
    protected function resolvePermissionName(array $input): string
    {
        return $this->getPermissionName();
    }

    protected function requiresConfirmation(array $input): bool
    {
        return false;
    }

    protected function buildConfirmationMessage(array $input): string
    {
        $policyMessage = $this->toolFlowPolicy($input)['confirmation']['message'] ?? null;
        if (is_string($policyMessage) && trim($policyMessage) !== '') {
            return $policyMessage;
        }

        return '该写操作需要确认。请回复“确认”继续，或回复“取消”终止。';
    }

    protected function confirmationTarget(array $input): array
    {
        return [];
    }

    /**
     * 通用确认 UI 描述，供前端渲染卡片。
     * 所有工具默认可复用该结构，子类可按需覆盖。
     */
    protected function confirmationUi(array $input): array
    {
        $toolName       = $this->toolName();
        $policy         = $this->toolFlowPolicy($input);
        $summary        = $this->buildConfirmationMessage($input);
        $fieldWhitelist = $policy['confirmation']['fields'] ?? [];
        if (! is_array($fieldWhitelist)) {
            $fieldWhitelist = [];
        }
        $fieldWhitelist = array_map(
            static fn ($field) => strtolower((string) $field),
            $fieldWhitelist
        );
        $items    = [];

        foreach ($input as $key => $value) {
            if ($fieldWhitelist !== [] && ! in_array(strtolower((string) $key), $fieldWhitelist, true)) {
                continue;
            }

            $items[] = [
                'label' => $this->humanizeConfirmationKey((string) $key),
                'value' => $this->formatConfirmationValue($value, (string) $key),
            ];
        }

        foreach ($this->confirmationExtraItems($input) as $extraItem) {
            if (! is_array($extraItem)) {
                continue;
            }

            $label = trim((string) ($extraItem['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $items[] = [
                'label' => $label,
                'value' => $this->formatConfirmationValue($extraItem['value'] ?? '', $label),
            ];
        }

        return [
            'title'   => '待确认操作',
            'summary' => $summary,
            'tool'    => $toolName,
            'items'   => $items,
            'actions' => [
                'confirm' => '确认执行',
                'cancel'  => '取消',
            ],
            'risk' => '写操作会修改业务数据，请先确认内容无误。',
        ];
    }

    protected function humanizeConfirmationKey(string $key): string
    {
        return app(AiFieldLabels::class)->humanizeKey($key);
    }

    protected function formatConfirmationValue(mixed $value, ?string $key = null): string
    {
        if (is_bool($value)) {
            return (string) app(AiFieldLabels::class)->humanizeValue($key, $value);
        }

        if ($value === null) {
            return '空';
        }

        if (is_scalar($value)) {
            $humanized = app(AiFieldLabels::class)->humanizeValue($key, $value);

            return is_scalar($humanized) ? (string) $humanized : (string) $value;
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($encoded) ? $encoded : '[复杂对象]';
    }

    protected function humanizeConfirmationValue(string $key, string $value): string
    {
        $humanized = app(AiFieldLabels::class)->humanizeValue($key, $value);

        return is_scalar($humanized) ? (string) $humanized : $value;
    }

    protected function resolveOrderStatusLabel(string $status): string
    {
        $humanized = app(AiFieldLabels::class)->humanizeValue('status', $status);

        return is_scalar($humanized) ? (string) $humanized : $status;
    }

    /**
     * 检查工具执行权限
     *
     * @throws \RuntimeException
     */
    protected function checkPermission(array $input = []): void
    {
        if ($this->isMcpExecution()) {
            $this->assertMcpToolAllowed();

            return;
        }

        $user = $this->getCurrentUser();

        if (! $user) {
            throw new \RuntimeException('请先登录');
        }

        // Root 用户跳过权限检查
        if ($user->is_root) {
            return;
        }

        $permissionName = $this->resolvePermissionName($input);
        $checker        = $this->getPermissionChecker();

        if (! $checker->canExecuteTool($user, $permissionName)) {
            throw new \RuntimeException('您没有执行此工具的权限');
        }
    }

    /**
     * 结果限制
     */
    protected function limitResults(array $data): array
    {
        if (count($data) <= $this->maxResults) {
            return $data;
        }

        return array_slice($data, 0, $this->maxResults);
    }

    /**
     * 输出长度限制
     */
    protected function limitOutput(array $data): array
    {
        $encoded = $this->encodeJson($data);
        if (strlen($encoded) <= $this->maxOutputLength || count($data) <= 1) {
            return $data;
        }

        $avgRowLength = strlen($encoded) / max(1, count($data));
        $maxRows      = (int) ($this->maxOutputLength / $avgRowLength);

        return array_slice($data, 0, max(1, $maxRows));
    }

    /**
     * 敏感字段模式（使用精确匹配和边界匹配）
     * 格式：'exact:字段名' 或 'regex:正则表达式' 或 'contains:子串'
     */
    protected array $sensitivePatterns = [
        'exact:password',
        'exact:passwd',
        'exact:secret',
        'exact:api_key',
        'exact:api_secret',
        'regex:/^.*_password$/i',
        'regex:/^.*_secret$/i',
        'regex:/^.*_key$/i',
        'regex:/^.*_token$/i',
        'regex:/^api[_-].*/i',
        'regex:/^secret[_-].*/i',
        'regex:/^password[_-].*/i',
        'regex:/^token[_-].*/i',
        'contains:_token',
        'contains:_secret',
    ];

    /**
     * 敏感数据脱敏
     */
    protected function redact(array $data): array
    {
        if (empty($this->sensitivePatterns) || empty($data)) {
            return $data;
        }

        // 预编译匹配规则
        $rules = $this->compiledSensitiveRules ??= $this->compileSensitiveRules();

        foreach ($data as &$row) {
            if (! is_array($row)) {
                continue;
            }

            $row = $this->redactRow($row);
        }

        return $data;
    }

    /**
     * 对单行关联数组脱敏（列表项、详情卡片等）。
     */
    protected function redactRow(array $row): array
    {
        if (empty($this->sensitivePatterns) || $row === []) {
            return $row;
        }

        $rules = $this->compiledSensitiveRules ??= $this->compileSensitiveRules();

        foreach ($row as $key => $value) {
            if ($this->isSensitiveKey($key, $rules)) {
                $row[$key] = '[REDACTED]';
            }
        }

        return $row;
    }

    /**
     * 编译敏感模式规则
     */
    protected function compileSensitiveRules(): array
    {
        $rules = [
            'exact'    => [],
            'regex'    => [],
            'contains' => [],
        ];

        foreach ($this->sensitivePatterns as $pattern) {
            if (str_starts_with($pattern, 'exact:')) {
                $rules['exact'][] = strtolower(substr($pattern, 6));
            } elseif (str_starts_with($pattern, 'regex:')) {
                $rules['regex'][] = substr($pattern, 6);
            } elseif (str_starts_with($pattern, 'contains:')) {
                $rules['contains'][] = strtolower(substr($pattern, 9));
            }
        }

        return $rules;
    }

    /**
     * 检查键名是否敏感
     */
    protected function isSensitiveKey(string $key, array $rules): bool
    {
        $lowerKey = strtolower($key);

        // 1. 精确匹配
        if (in_array($lowerKey, $rules['exact'], true)) {
            return true;
        }

        // 2. 正则匹配
        foreach ($rules['regex'] as $regex) {
            if (preg_match($regex, $key)) {
                return true;
            }
        }

        // 3. 包含匹配
        foreach ($rules['contains'] as $contains) {
            if (str_contains($lowerKey, $contains)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 脱敏邮箱地址
     */
    protected function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }

        $name   = $parts[0];
        $domain = $parts[1];

        if (strlen($name) <= 2) {
            return $name[0] . '***@' . $domain;
        }

        return substr($name, 0, 2) . '***@' . $domain;
    }

    /**
     * 格式化响应
     */
    protected function response(bool $success, mixed $data, string $message = ''): array
    {
        return [
            'success' => $success,
            'data'    => $data,
            'message' => $message,
        ];
    }

    /**
     * 格式化响应为 JSON 字符串（向后兼容，委托给 toolResponse）
     */
    protected function jsonResponse(bool $success, mixed $data, string $message = ''): string
    {
        $code = $success ? ToolResponseCode::SUCCESS : ToolResponseCode::BUSINESS_ERROR;
        $type = $this->inferTypeFromData($data, $success);

        return $this->toolResponse($success, $data, $message, $code, $type);
    }

    /**
     * 统一工具响应格式
     *
     * 标准结构：{success, code, message, data, meta}
     * 所有工具应使用此方法返回数据。
     */
    protected function toolResponse(
        bool $success,
        mixed $data = null,
        string $message = '',
        int $code = ToolResponseCode::SUCCESS,
        string $type = TypeInferenceRules::TYPE_CARD,
        array $extraMeta = [],
    ): string {
        return $this->encodeJson([
            'success' => $success,
            'code'    => $code,
            'message' => $message,
            'data'    => $data,
            'meta'    => array_merge([
                'type'      => $type,
                'tool'      => $this->toolName(),
                'category'  => $this->getCategory(),
                'timestamp' => now()->toIso8601String(),
            ], $extraMeta),
        ]);
    }

    /**
     * 获取工具所属分类
     */
    protected function getCategory(): string
    {
        $namespace = (new \ReflectionClass(static::class))->getNamespaceName();

        return strtolower(basename($namespace));
    }

    /**
     * 从数据结构推断消息类型（仅用于 jsonResponse 向后兼容）
     */
    private function inferTypeFromData(mixed $data, bool $success): string
    {
        if (! is_array($data)) {
            return TypeInferenceRules::TYPE_TEXT;
        }

        return TypeInferenceRules::infer($data);
    }

    /**
     * Escape output data to prevent XSS
     */
    protected function escapeOutput(mixed $data): mixed
    {
        if (is_string($data)) {
            $escaped = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');

            // Prevent javascript: protocol injection
            return preg_replace('/^javascript:/i', 'blocked:', $escaped);
        }

        if (is_array($data)) {
            $escaped = [];
            foreach ($data as $key => $value) {
                $escaped[$key] = $this->escapeOutput($value);
            }

            return $escaped;
        }

        return $data;
    }

    /**
     * 执行工具逻辑并自动处理异常
     */
    protected function executeSafely(callable $callback): string
    {
        try {
            $result = $callback();

            return is_string($result) ? $result : $this->encodeJson($result);
        } catch (\Throwable $e) {
            return $this->toolResponse(
                success: false,
                data: null,
                message: '操作失败：' . $e->getMessage(),
                code: ToolResponseCode::SYSTEM_ERROR,
                type: TypeInferenceRules::TYPE_TEXT,
            );
        }
    }

    /**
     * 统一分页参数归一化
     *
     * @return array{page:int, limit:int}
     */
    protected function normalizePagination(int $page, int $limit, int $maxLimit = 100): array
    {
        return [
            'page'  => max(1, $page),
            'limit' => min(max(1, $limit), $maxLimit),
        ];
    }

    /**
     * 转义 SQL LIKE 通配符
     */
    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }

    /**
     * 构建「表单采集」辅助结构，供前端渲染 data_entry_form 卡片。
     *
     * @param array<int, array<string, mixed>> $fields
     * @param array<string, mixed>             $initialValues
     */
    protected function buildFormHelper(
        string $title,
        array $fields,
        string $submitLabel = '提交',
        string $cancelLabel = '取消',
        string $summary = '',
        array $initialValues = [],
    ): array {
        return [
            'type'           => 'data_entry_form',
            'write_tool'     => $this->toolName(),
            'title'          => $title,
            'summary'        => $summary,
            'submit_label'   => $submitLabel,
            'cancel_label'   => $cancelLabel,
            'fields'         => $fields,
            'initial_values' => $initialValues,
        ];
    }

    protected function encodeJson(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
    }

    protected function toolName(): string
    {
        if (app()->bound(AiExtensionService::class)) {
            $registered = app(AiExtensionService::class)->registeredNameForClass(static::class);
            if ($registered !== null) {
                return $registered;
            }
        }

        return static::inferToolNameFromClass();
    }

    /**
     * 对外暴露工具名（注册名优先，与 HITL / tool_flow 契约一致）
     */
    public function getToolName(): string
    {
        return $this->toolName();
    }

    protected static function inferToolNameFromClass(): string
    {
        return Str::snake(str_replace('Tool', '', class_basename(static::class)));
    }

    protected function getToolExecutionContext(): ToolExecutionContext
    {
        return app()->bound(ToolExecutionContext::class)
            ? app(ToolExecutionContext::class)
            : new ToolExecutionContext;
    }

    protected function getPendingConfirmationService(): PendingToolConfirmationService
    {
        return app()->bound(PendingToolConfirmationService::class)
            ? app(PendingToolConfirmationService::class)
            : app(PendingToolConfirmationService::class);
    }

    protected function interceptConfirmation(array $input): ?string
    {
        if (($input['__confirmation_bypass'] ?? false) === true) {
            return null;
        }

        if (! $this->shouldEnterConfirmationFlow($input)) {
            return null;
        }

        $context            = $this->getToolExecutionContext();
        $adminUserId        = (int) ($context->get('admin_user_id') ?? $this->getCurrentUser()?->id ?? 0);
        $scene              = (string) ($context->get('scene') ?? $this->getScene());
        $clientSessionId    = (string) ($context->get('client_session_id') ?? '');
        $conversationId     = $context->get('conversation_id');
        $arguments          = $this->confirmationArguments($input);
        $confirmationId     = (string) ($input['__confirmation_id'] ?? '');
        $confirmationAction = strtolower((string) ($input['__confirmation_action'] ?? 'confirm'));
        $service            = $this->getPendingConfirmationService();

        if ($confirmationId !== '') {
            if ($confirmationAction === 'cancel') {
                $cancelled = $service->cancelByConfirmationId($adminUserId, $scene, $confirmationId);

                return $cancelled
                    ? $this->toolResponse(true, ['cancelled' => true], '已取消本次写入操作', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT)
                    : $this->toolResponse(false, null, '未找到可取消的确认操作，请重新发起请求', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
            }

            $confirmed = $service->consume(
                confirmationId: $confirmationId,
                adminUserId: $adminUserId,
                scene: $scene,
                clientSessionId: $clientSessionId,
                conversationId: is_string($conversationId) ? $conversationId : null,
                toolName: $this->toolName(),
                arguments: $arguments
            );

            return $confirmed === null
                ? $this->toolResponse(false, null, '未找到有效的确认操作，请重新发起请求', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT)
                : null;
        }

        $pending = $service->create(
            adminUserId: $adminUserId,
            scene: $scene,
            clientSessionId: $clientSessionId,
            conversationId: is_string($conversationId) ? $conversationId : null,
            toolName: $this->toolName(),
            toolClass: static::class,
            arguments: $arguments,
            confirmationMessage: $this->buildConfirmationMessage($arguments),
            ttlSeconds: $this->resolveConfirmationTtl($arguments)
        );

        return $this->toolResponse(
            success: false,
            data: [
                'confirmation_required' => true,
                'confirmation_id'       => $pending['id'],
                'confirmation_message'  => $pending['confirmation_message'],
                'tool_name'             => $pending['tool_name'],
                'arguments'             => $arguments,
                'target'                => $this->confirmationTarget($arguments),
                'ui'                    => $this->confirmationUi($arguments),
            ],
            message: 'CONFIRMATION_REQUIRED',
            code: ToolResponseCode::CONFIRMATION_REQUIRED,
            type: TypeInferenceRules::TYPE_CONFIRMATION,
        );
    }

    protected function confirmationArguments(array $input): array
    {
        return array_filter(
            $input,
            fn ($key) => ! in_array($key, ['__confirmation_id', '__confirmation_bypass', '__confirmation_action', '__list_pagination'], true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * 供子类追加确认卡片展示项（如“修改字段摘要”）。
     */
    protected function confirmationExtraItems(array $input): array
    {
        return [];
    }

    /**
     * 工具内部调用其他写工具时，统一透传确认绕过参数，避免重复二次确认。
     */
    protected function executeNestedTool(self $tool, array $input): mixed
    {
        return $tool->execute(array_merge($input, [
            '__confirmation_bypass' => true,
        ]));
    }

    /**
     * 创建标准的产品ID schema 字段
     */
    protected function productIdSchema(JsonSchema $schema, string $description = '商品 ID'): array
    {
        return [
            'product_id' => $schema
                ->integer()
                ->description($description)
                ->required(),
        ];
    }

    /**
     * 创建标准的分页 schema 字段
     */
    protected function paginationSchema(JsonSchema $schema, int $defaultPage = 1, int $defaultLimit = 20): array
    {
        return [
            'page' => $schema
                ->integer()
                ->description('页码，从 1 开始')
                ->default($defaultPage),
            'limit' => $schema
                ->integer()
                ->description('每页数量，最大 100')
                ->default($defaultLimit),
        ];
    }

    /**
     * 创建标准的排序 schema 字段
     */
    protected function sortSchema(JsonSchema $schema, array $fields = ['created_at'], string $defaultField = 'created_at', string $defaultOrder = 'desc'): array
    {
        return [
            'sort' => $schema
                ->string()
                ->description('排序字段')
                ->enum($fields)
                ->default($defaultField),
            'order' => $schema
                ->string()
                ->description('排序方向')
                ->enum(['asc', 'desc'])
                ->default($defaultOrder),
        ];
    }

    protected function isMcpExecution(): bool
    {
        return $this->getToolExecutionContext()->get('mcp_api_key') instanceof AiMcpApiKey;
    }

    protected function assertMcpToolAllowed(): void
    {
        $apiKey = $this->getToolExecutionContext()->get('mcp_api_key');

        if (! $apiKey instanceof AiMcpApiKey) {
            throw new \RuntimeException('Invalid MCP API Key context');
        }

        if (! $apiKey->isAllowedTool($this->toolName())) {
            throw new \RuntimeException('API Key 无权限执行此工具');
        }
    }

    protected function toolFlowPolicy(array $input = []): array
    {
        $toolName   = $this->toolName();
        $allTools   = AiToolFlowConfig::tools();
        $hasConfig  = array_key_exists($toolName, $allTools);
        $toolConfig = (array) ($allTools[$toolName] ?? []);

        $operation    = $this->resolveToolOperation($toolName, $toolConfig, $input);
        $confirmation = (array) ($toolConfig['confirmation'] ?? []);

        return [
            'operation'    => $operation,
            'confirmation' => $confirmation,
            'raw'          => $toolConfig,
            'has_config'   => $hasConfig,
        ];
    }

    protected function resolveToolOperation(string $toolName, array $toolConfig, array $input): string
    {
        $action    = strtolower((string) ($input['action'] ?? ''));
        $actionMap = (array) ($toolConfig['action_operation_map'] ?? []);
        if ($action !== '' && isset($actionMap[$action])) {
            return strtolower((string) $actionMap[$action]);
        }

        $configured = strtolower((string) ($toolConfig['operation'] ?? ''));
        if ($configured !== '') {
            return $configured;
        }

        return $this->inferOperationFromToolName($toolName);
    }

    protected function inferOperationFromToolName(string $toolName): string
    {
        $normalized = strtolower($toolName);

        foreach (['create', 'update', 'delete', 'list', 'detail', 'query', 'optimize'] as $operation) {
            if (str_contains($normalized, $operation)) {
                return $operation;
            }
        }

        return 'read';
    }

    protected function resolveConfirmationTtl(array $input): int
    {
        $policy     = $this->toolFlowPolicy($input);
        $configured = (int) ($policy['confirmation']['ttl'] ?? 0);
        if ($configured > 0) {
            return $configured;
        }

        return AiToolFlowConfig::defaultTtl();
    }

    /**
     * 固定化闭环规则：若配置层明确指定了确认策略，则优先走配置策略。
     * 仅当配置层未命中时，才回退到子类的 requiresConfirmation()。
     */
    protected function shouldEnterConfirmationFlow(array $input): bool
    {
        if ($this->isMcpExecution()
            && ! isset($input['__confirmation_id'])
            && ! isset($input['__confirmation_action'])) {
            return false;
        }

        $policyDecision = $this->policyRequiresConfirmation($input);
        if ($policyDecision !== null) {
            return $policyDecision;
        }

        return $this->requiresConfirmation($input);
    }

    protected function policyRequiresConfirmation(array $input): ?bool
    {
        $policy = $this->toolFlowPolicy($input);

        if (array_key_exists('required', $policy['confirmation'])) {
            return (bool) $policy['confirmation']['required'];
        }

        $operation             = strtolower((string) ($policy['operation'] ?? 'read'));
        $operationConfirmation = AiToolFlowConfig::operationConfirmation();

        if (array_key_exists($operation, $operationConfirmation)) {
            return (bool) $operationConfirmation[$operation];
        }

        return null;
    }
}
