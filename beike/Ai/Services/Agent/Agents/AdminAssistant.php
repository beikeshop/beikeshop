<?php

namespace Beike\Ai\Services\Agent\Agents;

use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;

/**
 * 后台管理助手
 */
class AdminAssistant extends BaseAgent implements HasProviderOptions
{
    /**
     * Markdown 提示词文件路径
     */
    protected ?string $promptFile = 'admin-assistant.md';

    /**
     * Agent 描述
     */
    public function description(): string
    {
        return 'BeikeShop 后台管理助手，拥有完整的管理权限';
    }

    protected function getCoreTools(): array
    {
        return [
            \Beike\Ai\Services\Tool\Tools\Product\ProductListTool::class,
            \Beike\Ai\Services\Tool\Tools\Product\ProductDetailTool::class,
            \Beike\Ai\Services\Tool\Tools\Product\ProductCreateTool::class,
            \Beike\Ai\Services\Tool\Tools\Product\ProductUpdateTool::class,
            \Beike\Ai\Services\Tool\Tools\Product\ProductDeleteTool::class,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function quickPrompts(): array
    {
        return [
            [
                'key'  => 'sales-overview',
                'text' => '查询今天的销售数据',
                'tool' => 'orders.analytics',
                'sort' => 10,
            ],
            [
                'key'  => 'inventory-overview',
                'text' => '查看库存预警',
                'tool' => 'product_analytics',
                'sort' => 20,
            ],
            [
                'key'  => 'customer-overview',
                'text' => '分析客户行为',
                'tool' => 'customers.behavior',
                'sort' => 30,
            ],
            [
                'key'  => 'product-overview',
                'text' => '查看热销商品',
                'tool' => 'products.analytics',
                'sort' => 40,
            ],
        ];
    }

    /**
     * 获取场景标识
     */
    public function getScene(): string
    {
        return 'admin';
    }

    /**
     * 获取提供商特定选项
     */
    public function providerOptions(Lab|string $provider): array
    {
        // Ollama 模型默认启用思考模式，会增加响应时间且对管理操作不必要
        if ($provider === 'ollama' || $provider === Lab::Ollama) {
            return [
                'think' => false,
            ];
        }

        return [];
    }
}
