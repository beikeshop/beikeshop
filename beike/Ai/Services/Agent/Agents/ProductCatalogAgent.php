<?php

namespace Beike\Ai\Services\Agent\Agents;

use Beike\Ai\Services\Tool\Tools\Product\ProductAnalyticsTool;
use Beike\Ai\Services\Tool\Tools\Product\ProductCreateTool;
use Beike\Ai\Services\Tool\Tools\Product\ProductDeleteTool;
use Beike\Ai\Services\Tool\Tools\Product\ProductDetailTool;
use Beike\Ai\Services\Tool\Tools\Product\ProductListTool;
use Beike\Ai\Services\Tool\Tools\Product\ProductOptimizationTool;
use Beike\Ai\Services\Tool\Tools\Product\ProductUpdateTool;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;

/**
 * 商品目录 Agent
 *
 * 专注于商品管理、库存监控、销售分析和内容优化的AI助手。
 * 提供商品 CRUD、库存预警、销售分析、内容优化等功能。
 */
class ProductCatalogAgent extends BaseAgent implements HasProviderOptions
{
    /**
     * Markdown 提示词文件路径
     */
    protected ?string $promptFile = 'product-catalog.md';

    /**
     * Agent 描述
     */
    public function description(): string
    {
        return '商品目录专属AI助手，专注于商品管理、库存监控、销售分析和内容优化';
    }

    /**
     * 获取 Agent 名称（用于显示）
     */
    public function getName(): string
    {
        return '商品目录';
    }

    /**
     * 获取 Agent 描述（用于显示）
     */
    public function getDescription(): string
    {
        return '专注于商品管理、库存监控、销售分析和内容优化的AI助手';
    }

    /**
     * 获取场景标识
     */
    public function getScene(): string
    {
        return 'product-catalog';
    }

    /**
     * 获取核心工具列表
     */
    protected function getCoreTools(): array
    {
        return [
            ProductListTool::class,
            ProductDetailTool::class,
            ProductCreateTool::class,
            ProductUpdateTool::class,
            ProductDeleteTool::class,
            ProductAnalyticsTool::class,
            ProductOptimizationTool::class,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function quickPrompts(): array
    {
        return [
            [
                'key'  => 'product-detail',
                'text' => '查某个商品详情',
                'tool' => 'products.detail',
                'sort' => 10,
            ],
            [
                'key'  => 'best-selling-products',
                'text' => '看热销商品排行',
                'tool' => 'products.analytics',
                'sort' => 20,
            ],
            [
                'key'  => 'inventory-alert-products',
                'text' => '看库存预警商品',
                'tool' => 'product_analytics',
                'sort' => 30,
            ],
            [
                'key'  => 'optimize-product-copy',
                'text' => '优化商品标题和卖点',
                'tool' => 'products.optimization',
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
