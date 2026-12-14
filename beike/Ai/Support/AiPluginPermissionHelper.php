<?php

namespace Beike\Ai\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * AI 插件权限辅助类
 * 帮助插件开发者快速集成 AI 权限
 */
class AiPluginPermissionHelper
{
    /**
     * 注册插件 AI 权限
     *
     * @param string $pluginCode  插件代码，如 'payment_wechat'
     * @param array  $permissions 权限配置
     * @return void
     *
     * @example
     * AiPluginPermissionHelper::registerPermissions('payment_wechat', [
     *     'access' => '访问微信支付助手',
     *     'tool_refund' => '执行退款操作',
     *     'config' => '管理配置',
     * ]);
     */
    public static function registerPermissions(string $pluginCode, array $permissions): void
    {
        $guard = 'web_admin';

        foreach ($permissions as $action => $description) {
            $permissionName = "ai_plugin_{$pluginCode}_{$action}";
            Permission::findOrCreate($permissionName, $guard);
        }
    }

    /**
     * 给角色分配插件权限
     *
     * @param string $roleName   角色名称
     * @param string $pluginCode 插件代码
     * @param array  $actions    权限动作列表
     * @return void
     *
     * @example
     * AiPluginPermissionHelper::assignToRole('admin', 'payment_wechat', ['access', 'tool_refund', 'config']);
     */
    public static function assignToRole(string $roleName, string $pluginCode, array $actions): void
    {
        $guard = 'web_admin';

        try {
            $role = Role::findByName($roleName, $guard);

            $permissions = array_map(function ($action) use ($pluginCode) {
                return "ai_plugin_{$pluginCode}_{$action}";
            }, $actions);

            $role->givePermissionTo($permissions);
        } catch (\Exception $e) {
            // 角色不存在
        }
    }

    /**
     * 删除插件权限
     *
     * @param string $pluginCode 插件代码
     * @param array  $actions    权限动作列表，为空则删除所有插件权限
     * @return void
     */
    public static function deletePermissions(string $pluginCode, array $actions = []): void
    {
        $guard = 'web_admin';

        if (empty($actions)) {
            // 删除所有插件权限
            $permissions = Permission::where('name', 'like', "ai_plugin_{$pluginCode}_%")
                ->where('guard_name', $guard)
                ->get();
        } else {
            // 删除指定权限
            $permissionNames = array_map(function ($action) use ($pluginCode) {
                return "ai_plugin_{$pluginCode}_{$action}";
            }, $actions);

            $permissions = Permission::whereIn('name', $permissionNames)
                ->where('guard_name', $guard)
                ->get();
        }

        foreach ($permissions as $permission) {
            $permission->delete();
        }
    }

    /**
     * 检查用户是否有插件权限
     *
     * @param mixed  $user       用户对象
     * @param string $pluginCode 插件代码
     * @param string $action     权限动作
     * @return bool
     */
    public static function hasPermission(mixed $user, string $pluginCode, string $action): bool
    {
        if (! $user) {
            return false;
        }

        // Root 用户拥有所有权限
        if (isset($user->is_root) && $user->is_root) {
            return true;
        }

        $permissionName = "ai_plugin_{$pluginCode}_{$action}";

        return $user->can($permissionName);
    }

    /**
     * 获取插件所有权限
     *
     * @param string $pluginCode 插件代码
     * @return \Illuminate\Support\Collection
     */
    public static function getPluginPermissions(string $pluginCode)
    {
        $guard = 'web_admin';

        return Permission::where('name', 'like', "ai_plugin_{$pluginCode}_%")
            ->where('guard_name', $guard)
            ->get();
    }

    /**
     * 生成权限名称
     *
     * @param string $pluginCode 插件代码
     * @param string $action     权限动作
     * @return string
     */
    public static function makePermissionName(string $pluginCode, string $action): string
    {
        return "ai_plugin_{$pluginCode}_{$action}";
    }

    /**
     * 批量注册权限并分配给管理员
     *
     * @param string $pluginCode    插件代码
     * @param array  $permissions   权限配置 [action => description]
     * @param bool   $assignToAdmin 是否自动分配给管理员角色
     * @return void
     */
    public static function registerAndAssign(
        string $pluginCode,
        array $permissions,
        bool $assignToAdmin = true
    ): void {
        // 注册权限
        self::registerPermissions($pluginCode, $permissions);

        // 分配给管理员
        if ($assignToAdmin) {
            $actions = array_keys($permissions);
            self::assignToRole('admin', $pluginCode, $actions);
        }
    }
}
