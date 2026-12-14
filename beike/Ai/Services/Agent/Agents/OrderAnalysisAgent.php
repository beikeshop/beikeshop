<?php

namespace Beike\Ai\Services\Agent\Agents;

use Beike\Ai\Services\Tool\Tools\Order\OrderAnalyticsTool;
use Beike\Ai\Services\Tool\Tools\Order\OrderQueryTool;
use Beike\Ai\Services\Tool\Tools\Order\OrderStatusUpdateTool;
use Beike\Ai\Services\Tool\Tools\Order\OrderTrendTool;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;

/**
 * 订单分析 Agent
 *
 * 专注于订单数据分析、销售统计、趋势分析和转化洞察的AI助手。
 * 提供订单查询、销售统计、趋势分析和商品排行等功能。
 */
class OrderAnalysisAgent extends BaseAgent implements HasProviderOptions
{
    /**
     * Markdown 提示词文件路径
     */
    protected ?string $promptFile = 'order-analysis.md';

    /**
     * Agent 描述
     */
    public function description(): string
    {
        return '订单分析专属AI助手，专注于订单数据分析、销售统计、趋势分析和转化洞察';
    }

    /**
     * 获取 Agent 名称（用于显示）
     */
    public function getName(): string
    {
        return '订单分析';
    }

    /**
     * 获取 Agent 描述（用于显示）
     */
    public function getDescription(): string
    {
        return '专注于订单数据分析、销售统计、趋势分析和转化洞察的AI助手';
    }

    /**
     * 获取场景标识
     */
    public function getScene(): string
    {
        return 'order-analysis';
    }

    /**
     * 获取核心工具列表
     */
    protected function getCoreTools(): array
    {
        return [
            OrderQueryTool::class,
            OrderAnalyticsTool::class,
            OrderTrendTool::class,
            OrderStatusUpdateTool::class,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function quickPrompts(): array
    {
        return [
            [
                'key'  => 'order-detail',
                'text' => '查某个订单详情',
                'tool' => 'orders.query',
                'sort' => 10,
            ],
            [
                'key'  => 'today-sales',
                'text' => '看今天销售统计',
                'tool' => 'orders.analytics',
                'sort' => 20,
            ],
            [
                'key'  => 'order-trend',
                'text' => '看最近订单趋势',
                'tool' => 'orders.trend',
                'sort' => 30,
            ],
            [
                'key'  => 'ship-order',
                'text' => '把订单改成已发货',
                'tool' => 'orders.status-update',
                'sort' => 40,
            ],
        ];
    }

    /**
     * 获取提供商特定选项
     */
    public function providerOptions(Lab|string $provider): array
    {
        if ($provider === 'ollama' || $provider === Lab::Ollama) {
            return ['think' => false];
        }

        return [];
    }
}
