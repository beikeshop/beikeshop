<?php

namespace Beike\Ai\Services\Agent\Agents;

use Beike\Ai\Services\Tool\Tools\Customer\CustomerQueryTool;
use Beike\Ai\Services\Tool\Tools\Customer\RefundProcessTool;

/**
 * 客服 Agent
 */
class CustomerServiceAgent extends BaseAgent
{
    /**
     * Markdown 提示词文件路径
     */
    protected ?string $promptFile = 'customer-service.md';

    /**
     * Agent 描述（用于文档和路由）
     */
    public function description(): string
    {
        return '客服助手 - 处理客户咨询、投诉和退货请求';
    }

    /**
     * 获取场景标识
     */
    public function getScene(): string
    {
        return 'customer-service';
    }

    /**
     * 获取核心工具列表
     */
    protected function getCoreTools(): array
    {
        return [
            CustomerQueryTool::class,
            RefundProcessTool::class,
        ];
    }
}
