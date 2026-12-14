<?php

namespace Beike\Ai\Services\Agent\Agents;

use Beike\Ai\Services\Tool\Tools\Customer\CustomerAnalyticsTool;
use Beike\Ai\Services\Tool\Tools\Customer\CustomerBehaviorTool;
use Beike\Ai\Services\Tool\Tools\Customer\CustomerCreateTool;
use Beike\Ai\Services\Tool\Tools\Customer\CustomerDeleteTool;
use Beike\Ai\Services\Tool\Tools\Customer\CustomerQueryTool;
use Beike\Ai\Services\Tool\Tools\Customer\CustomerRmaTool;
use Beike\Ai\Services\Tool\Tools\Customer\CustomerUpdateTool;
use Beike\Ai\Services\Tool\Tools\Customer\CustomerWishlistTool;
use Beike\Ai\Services\Tool\Tools\Customer\RefundProcessTool;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;

/**
 * 客户洞察 Agent
 *
 * 专注于客户数据分析、行为洞察、价值分层和个性化推荐的AI助手。
 * 提供客户查询、统计分析、购买行为分析和产品偏好等功能。
 */
class CustomerInsightAgent extends BaseAgent implements HasProviderOptions
{
    /**
     * Markdown 提示词文件路径
     */
    protected ?string $promptFile = 'customer-insight.md';

    /**
     * Agent 描述
     */
    public function description(): string
    {
        return '客户洞察专属AI助手，专注于客户数据分析、行为洞察、价值分层和个性化推荐';
    }

    /**
     * 获取 Agent 名称（用于显示）
     */
    public function getName(): string
    {
        return '客户洞察';
    }

    /**
     * 获取 Agent 描述（用于显示）
     */
    public function getDescription(): string
    {
        return '专注于客户数据分析、行为洞察、价值分层和个性化推荐的AI助手';
    }

    /**
     * 获取场景标识
     */
    public function getScene(): string
    {
        return 'customer-insight';
    }

    /**
     * 获取核心工具列表
     */
    protected function getCoreTools(): array
    {
        return [
            CustomerQueryTool::class,
            CustomerCreateTool::class,
            CustomerUpdateTool::class,
            CustomerDeleteTool::class,
            CustomerAnalyticsTool::class,
            CustomerBehaviorTool::class,
            CustomerWishlistTool::class,
            CustomerRmaTool::class,
            RefundProcessTool::class,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function quickPrompts(): array
    {
        return [
            [
                'key'  => 'customer-profile',
                'text' => '查某个客户资料',
                'tool' => 'customers.query',
                'sort' => 10,
            ],
            [
                'key'  => 'top-customers',
                'text' => '看高价值客户排行',
                'tool' => 'customers.analytics',
                'sort' => 20,
            ],
            [
                'key'  => 'recent-customer-behavior',
                'text' => '看客户最近购买行为',
                'tool' => 'customers.behavior',
                'sort' => 30,
            ],
            [
                'key'  => 'refund-request',
                'text' => '处理一笔退货申请',
                'tool' => 'customers.refund-process',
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
