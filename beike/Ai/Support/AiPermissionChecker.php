<?php

namespace Beike\Ai\Support;

use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\Security\AuditLogger;
use Beike\Models\AdminUser;
use RuntimeException;

/**
 * AI 权限检查器
 * 基于 beikeshop 现有的 Spatie Permission 系统
 */
class AiPermissionChecker
{
    /**
     * 审计日志记录器
     */
    protected ?AuditLogger $auditLogger;

    public function __construct(?AuditLogger $auditLogger = null)
    {
        $this->auditLogger = $auditLogger;
    }

    /**
     * 检查用户是否有 Agent 访问权限
     *
     * @param AdminUser|null $user
     * @param string         $agentScene
     * @return bool
     */
    public function canAccessAgent(?AdminUser $user, string $agentScene): bool
    {
        if (! $user) {
            return false;
        }

        // Root 用户拥有所有权限
        if ($user->is_root) {
            return true;
        }

        foreach ($this->getAgentPermissionAliases($agentScene) as $alias) {
            if ($user->can("ai_agent_{$alias}")) {
                return true;
            }
        }

        return false;
    }

    /**
     * 检查用户是否有工具执行权限
     *
     * @param AdminUser|null $user
     * @param string         $toolName
     * @return bool
     */
    public function canExecuteTool(?AdminUser $user, string $toolName): bool
    {
        if (! $user) {
            return false;
        }

        // Root 用户拥有所有权限
        if ($user->is_root) {
            return true;
        }

        $permission = "ai_tool_{$toolName}";

        return $user->can($permission);
    }

    /**
     * 检查用户是否有会话管理权限
     *
     * @param AdminUser|null $user
     * @param string         $action
     * @return bool
     */
    public function canManageSession(?AdminUser $user, string $action): bool
    {
        if (! $user) {
            return false;
        }

        // Root 用户拥有所有权限
        if ($user->is_root) {
            return true;
        }

        $permission = "ai_session_{$action}";

        return $user->can($permission);
    }

    /**
     * 检查用户是否有工作流权限
     *
     * @param AdminUser|null $user
     * @param string         $action
     * @return bool
     */
    public function canManageWorkflow(?AdminUser $user, string $action): bool
    {
        if (! $user) {
            return false;
        }

        // Root 用户拥有所有权限
        if ($user->is_root) {
            return true;
        }

        $permission = "ai_workflow_{$action}";

        return $user->can($permission);
    }

    /**
     * 检查用户是否有配置管理权限
     *
     * @param AdminUser|null $user
     * @param string         $configType
     * @return bool
     */
    public function canManageConfig(?AdminUser $user, string $configType): bool
    {
        if (! $user) {
            return false;
        }

        // Root 用户拥有所有权限
        if ($user->is_root) {
            return true;
        }

        $permission = "ai_{$configType}_manage";

        return $user->can($permission);
    }

    /**
     * 要求用户必须有 Agent 访问权限，否则抛出异常
     *
     * @param  AdminUser|null   $user
     * @param  string           $agentScene
     * @throws RuntimeException
     */
    public function requireAgentAccess(?AdminUser $user, string $agentScene): void
    {
        if (! $user) {
            throw new RuntimeException('请先登录');
        }

        if (! $this->canAccessAgent($user, $agentScene)) {
            $this->logPermissionDenied($user, "ai_agent_{$agentScene}", 'agent');

            throw new RuntimeException('您没有访问此助手的权限');
        }
    }

    /**
     * 要求用户必须有工具执行权限，否则抛出异常
     *
     * @param  AdminUser|null   $user
     * @param  string           $toolName
     * @throws RuntimeException
     */
    public function requireToolExecution(?AdminUser $user, string $toolName): void
    {
        if (! $user) {
            throw new RuntimeException('请先登录');
        }

        if (! $this->canExecuteTool($user, $toolName)) {
            $this->logPermissionDenied($user, "ai_tool_{$toolName}", 'tool');

            throw new RuntimeException('您没有执行此工具的权限');
        }
    }

    /**
     * 获取用户可访问的所有 Agent 场景
     *
     * @param AdminUser|null $user
     * @return array
     */
    public function getAccessibleAgents(?AdminUser $user): array
    {
        if (! $user) {
            return [];
        }

        // Root 用户可以访问所有 Agent
        if ($user->is_root) {
            return $this->allAgentScenes();
        }

        $agents    = [];
        $allAgents = $this->allAgentScenes();

        foreach ($allAgents as $agent) {
            if ($this->canAccessAgent($user, $agent)) {
                $agents[] = $agent;
            }
        }

        return $agents;
    }

    /**
     * 新旧场景名权限兼容映射
     */
    protected function getAgentPermissionAliases(string $agentScene): array
    {
        $map = [
            'admin'            => ['admin'],
            'supervisor'       => ['supervisor', 'admin'],
            'order-analysis'   => ['order_analysis', 'order-analysis', 'sales'],
            'customer-insight' => ['customer_insight', 'customer-insight', 'customer_service'],
            'product-catalog'  => ['product_catalog', 'product-catalog', 'inventory'],
            'customer-service' => ['customer_service', 'customer-service'],
            'articles'         => ['articles'],
            // 旧命名反向兼容
            'sales'            => ['sales', 'order_analysis', 'order-analysis'],
            'customer_service' => ['customer_service', 'customer_insight', 'customer-insight', 'customer-service'],
            'inventory'        => ['inventory', 'product_catalog', 'product-catalog'],
        ];

        return $map[$agentScene] ?? [$agentScene];
    }

    /**
     * 合并核心场景与插件注册场景
     *
     * @return array<int, string>
     */
    protected function allAgentScenes(): array
    {
        $coreAgents = [
            'admin',
            'supervisor',
            'order-analysis',
            'customer-insight',
            'product-catalog',
            'customer-service',
            // 兼容旧场景命名
            'customer_service',
            'sales',
            'inventory',
        ];

        try {
            $extensionScenes = app(AiExtensionService::class)->scenes();
        } catch (\Throwable) {
            $extensionScenes = [];
        }

        return array_values(array_unique(array_merge($coreAgents, $extensionScenes)));
    }

    /**
     * 获取用户可执行的所有工具
     *
     * @param AdminUser|null $user
     * @return array
     */
    public function getExecutableTools(?AdminUser $user): array
    {
        if (! $user) {
            return [];
        }

        if ($user->is_root) {
            return AiPermissionCatalog::toolSlugs();
        }

        $tools = [];

        foreach (AiPermissionCatalog::toolSlugs() as $tool) {
            if ($this->canExecuteTool($user, $tool)) {
                $tools[] = $tool;
            }
        }

        return $tools;
    }

    /**
     * 记录权限拒绝事件
     *
     * @param AdminUser $user
     * @param string    $permission
     * @param string    $resourceType
     */
    protected function logPermissionDenied(AdminUser $user, string $permission, string $resourceType): void
    {
        if (! $this->auditLogger) {
            return;
        }

        $this->auditLogger->logSecurityEvent([
            'action'        => 'ai_permission_denied',
            'user_id'       => $user->id,
            'permission'    => $permission,
            'resource_type' => $resourceType,
            'ip'            => request()->ip(),
            'user_agent'    => request()->userAgent(),
        ]);
    }
}
