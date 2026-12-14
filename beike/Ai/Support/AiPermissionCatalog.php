<?php

namespace Beike\Ai\Support;

/**
 * Core AI permission codes shared by migrations, role UI, and runtime checks.
 */
class AiPermissionCatalog
{
    /**
     * @return array<int, string>
     */
    public static function routeCodes(): array
    {
        $routes = [
            'ai_agent_admin',
            'ai_agent_supervisor',
            'ai_agent_customer_service',
            'ai_agent_sales',
            'ai_agent_order_analysis',
            'ai_agent_inventory',
            'ai_agent_product_catalog',
            'ai_agent_customer_insight',

            'ai_tool_product_read',
            'ai_tool_product_write',
            'ai_tool_product_delete',
            'ai_tool_order_read',
            'ai_tool_order_process',
            'ai_tool_customer_read',
            'ai_tool_report_generate',

            'ai_session_create',
            'ai_session_view_own',
            'ai_session_view_all',
            'ai_session_delete',

            'ai_workflow_create',
            'ai_workflow_execute',
            'ai_workflow_manage',

            'ai_config_manage',
            'ai_prompt_manage',
        ];

        return hook_filter('ai.permissions.routes', $routes);
    }

    /**
     * @return array<int, string>
     */
    public static function toolSlugs(): array
    {
        $slugs = [];

        foreach (self::routeCodes() as $code) {
            if (str_starts_with($code, 'ai_tool_')) {
                $slugs[] = substr($code, strlen('ai_tool_'));
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * @return array<string, string>
     */
    public static function displayNames(): array
    {
        $names = [
            'ai_agent_admin'              => '访问管理助手',
            'ai_agent_supervisor'         => '访问督导助手',
            'ai_agent_customer_service'   => '访问客服助手',
            'ai_agent_sales'              => '访问销售分析助手（旧）',
            'ai_agent_order_analysis'     => '访问订单分析助手',
            'ai_agent_inventory'          => '访问库存管理助手（旧）',
            'ai_agent_product_catalog'    => '访问商品目录助手',
            'ai_agent_customer_insight'   => '访问客户洞察助手',

            'ai_tool_product_read'     => '商品查询工具',
            'ai_tool_product_write'    => '商品编辑工具',
            'ai_tool_product_delete'   => '商品删除工具',
            'ai_tool_order_read'       => '订单查询工具',
            'ai_tool_order_process'    => '订单处理工具',
            'ai_tool_customer_read'    => '客户查询工具',
            'ai_tool_report_generate'  => '报表生成工具',

            'ai_session_create'    => '创建 AI 会话',
            'ai_session_view_own'  => '查看自己的会话',
            'ai_session_view_all'  => '查看所有会话',
            'ai_session_delete'    => '删除会话',

            'ai_workflow_create'  => '创建工作流',
            'ai_workflow_execute' => '执行工作流',
            'ai_workflow_manage'  => '管理工作流',

            'ai_config_manage' => 'AI 配置管理',
            'ai_prompt_manage' => '提示词管理',
        ];

        return hook_filter('ai.permission.names', $names);
    }
}
