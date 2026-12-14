<?php

namespace Beike\Ai\Services\Tool\Tools\Product;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Ai\Support\ProductCardPresenter;
use Beike\Models\OrderProduct;
use Beike\Models\Product;
use Beike\Models\ProductSku;

/**
 * 商品数据分析工具
 *
 * 提供库存预警、销售统计、热销/滞销商品分析等功能。
 */
class ProductAnalyticsTool extends BaseTool
{
    public function description(): string
    {
        return '商品数据分析，包括库存预警、销售统计、滞销/热销分析';
    }

    public function schema($schema): array
    {
        return [
            'metric' => $schema->string()
                ->description('分析指标：low_stock, sales, best_sellers, slow_movers')
                ->enum(['low_stock', 'sales', 'best_sellers', 'slow_movers'])
                ->default('low_stock'),
            'product_id' => $schema->integer()->description('商品ID（用于单个商品分析）'),
            'threshold'  => $schema->integer()->description('库存预警阈值')->default(10),
            'period'     => $schema->string()
                ->description('统计周期：week, month')
                ->enum(['week', 'month'])
                ->default('month'),
            'limit' => $schema->integer()->description('返回数量')->default(10),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $metric = $input['metric'] ?? 'low_stock';
        $limit  = $this->normalizePagination(1, (int) ($input['limit'] ?? 10))['limit'];

        return match ($metric) {
            'low_stock'    => $this->getLowStockProducts($input['threshold'] ?? 10),
            'sales'        => $this->getProductSales($input['product_id'] ?? null),
            'best_sellers' => $this->getBestSellers($limit, $input['period'] ?? 'month'),
            'slow_movers'  => $this->getSlowMovers($limit),
        };
    }

    private function getLowStockProducts(int $threshold): string
    {
        $lowStockSkus = ProductSku::query()
            ->select(['id', 'product_id', 'sku', 'quantity', 'price'])
            ->where('quantity', '<=', $threshold)
            ->whereHas('product', function ($query) {
                $query->where('active', true);
            })
            ->with([
                'product:id,active',
                'product.description:id,product_id,name',
                'product.masterSku:id,product_id,price,quantity,sku',
            ])
            ->orderBy('quantity')
            ->get()
            ->map(function ($sku) {
                return [
                    'id'       => $sku->product->id,
                    'name'     => $sku->product->description?->name ?? '',
                    'sku'      => $sku->sku,
                    'quantity' => $sku->quantity,
                    'price'    => $sku->price,
                    'active'   => (bool) $sku->product->active,
                ];
            })
            ->unique('id')
            ->values();

        $count      = $lowStockSkus->count();
        $productIds = $lowStockSkus->pluck('id')->map(static fn ($id) => (int) $id)->all();

        $message = $count > 0
            ? sprintf('共 %d 件商品库存低于或等于 %d', $count, $threshold)
            : sprintf('暂无库存低于或等于 %d 的在售商品', $threshold);

        return $this->renderAnalyticsProductList(
            metric: 'low_stock',
            listQuery: [
                'metric'    => 'low_stock',
                'threshold' => $threshold,
            ],
            listEyebrow: '库存',
            listTitle: '低库存商品',
            message: $message,
            rawProducts: $lowStockSkus->toArray(),
            productIds: $productIds,
            extraPayload: ['threshold' => $threshold],
        );
    }

    private function getProductSales(?int $productId): string
    {
        if (! $productId) {
            return $this->toolResponse(false, null, '请提供商品ID', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $product = Product::query()
            ->select(['id'])
            ->with([
                'description:id,product_id,name',
                'masterSku:id,product_id,price',
                'skus:id,product_id,quantity',
            ])
            ->find($productId);
        if (! $product) {
            return $this->toolResponse(false, null, '商品不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $sales = OrderProduct::where('product_id', $productId)
            ->whereHas('order', function ($query) {
                $query->whereIn('status', ['paid', 'shipped', 'completed']);
            })
            ->selectRaw('SUM(quantity) as total_quantity, SUM(quantity * price) as total_amount')
            ->first();

        return $this->toolResponse(true, [
            'product' => [
                'id'            => $product->id,
                'name'          => $product->description?->name ?? '',
                'price'         => $product->masterSku?->price  ?? 0,
                'current_stock' => $product->skus->sum('quantity'),
            ],
            'total_quantity_sold' => (int) ($sales->total_quantity ?? 0),
            'total_amount'        => round((float) ($sales->total_amount ?? 0), 2),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function getBestSellers(int $limit, string $period): string
    {
        $startDate = $this->salesWindowStart($period);

        $bestSellers = OrderProduct::select('product_id', 'name')
            ->selectRaw('SUM(quantity) as total_quantity, SUM(quantity * price) as total_amount')
            ->whereHas('order', function ($query) use ($startDate) {
                $query->where('orders.created_at', '>=', $startDate)
                    ->whereIn('status', ['paid', 'shipped', 'completed']);
            })
            ->groupBy('product_id', 'name')
            ->orderByDesc('total_quantity')
            ->limit($limit)
            ->get();

        $rawProducts = $bestSellers->map(fn ($row) => [
            'product_id'    => (int) $row->product_id,
            'name'          => $row->name,
            'quantity_sold' => (int) $row->total_quantity,
            'total_amount'  => round((float) $row->total_amount, 2),
        ])->values();

        $count       = $rawProducts->count();
        $productIds  = $rawProducts->pluck('product_id')->all();
        $periodLabel = $this->periodLabel($period);

        $message = $count > 0
            ? sprintf('%s热销商品 Top %d（共 %d 件）', $periodLabel, min($limit, $count), $count)
            : sprintf('%s暂无热销商品数据', $periodLabel);

        return $this->renderAnalyticsProductList(
            metric: 'best_sellers',
            listQuery: [
                'metric' => 'best_sellers',
                'period' => $period,
                'limit'  => $limit,
            ],
            listEyebrow: '分析',
            listTitle: $periodLabel . '热销排行',
            message: $message,
            rawProducts: $rawProducts->toArray(),
            productIds: $productIds,
            extraPayload: ['period' => $period],
        );
    }

    private function getSlowMovers(int $limit): string
    {
        $salesThreshold = 2;

        $slowMovers = Product::query()
            ->where('active', true)
            ->leftJoin('order_products', 'products.id', '=', 'order_products.product_id')
            ->leftJoin('orders', function ($join) {
                $join->on('order_products.order_id', '=', 'orders.id')
                    ->whereIn('orders.status', ['paid', 'shipped', 'completed'])
                    ->where('orders.created_at', '>=', now()->subDays(30));
            })
            ->selectRaw('products.id, COUNT(CASE WHEN orders.id IS NOT NULL THEN order_products.id END) as sales_count')
            ->groupBy('products.id')
            ->having('sales_count', '<=', $salesThreshold)
            ->with([
                'description:id,product_id,name',
                'masterSku:id,product_id,price,quantity,sku',
                'brand',
                'categories.descriptions',
                'skus',
            ])
            ->orderBy('sales_count')
            ->limit($limit)
            ->get();

        $rawProducts = $slowMovers->map(fn ($product) => [
            'id'          => (int) $product->id,
            'name'        => $product->description?->name ?? '',
            'sales_count' => (int) $product->sales_count,
        ])->values();

        $count      = $rawProducts->count();
        $productIds = $rawProducts->pluck('id')->all();

        $message = $count > 0
            ? sprintf('近30天销量不超过 %d 件的滞销商品（共 %d 件）', $salesThreshold, $count)
            : '近30天暂无符合条件的滞销商品';

        return $this->renderAnalyticsProductList(
            metric: 'slow_movers',
            listQuery: [
                'metric' => 'slow_movers',
                'limit'  => $limit,
            ],
            listEyebrow: '分析',
            listTitle: '滞销商品',
            message: $message,
            rawProducts: $rawProducts->toArray(),
            productIds: $productIds,
            extraPayload: [
                'period'    => 'last_30_days',
                'threshold' => $salesThreshold,
            ],
        );
    }

    /**
     * @param list<int>                  $productIds
     * @param array<string, mixed>       $listQuery
     * @param list<array<string, mixed>> $rawProducts
     * @param array<string, mixed>       $extraPayload
     */
    private function renderAnalyticsProductList(
        string $metric,
        array $listQuery,
        string $listEyebrow,
        string $listTitle,
        string $message,
        array $rawProducts,
        array $productIds,
        array $extraPayload = [],
    ): string {
        $items = $this->formatProductCardsInOrder($productIds);
        $count = count($items);

        return $this->toolResponse(true, array_merge($extraPayload, [
            'metric'   => $metric,
            'count'    => $count,
            'products' => $rawProducts,
            'html'     => view('ai::admin.ai-chat.components.product-list', [
                'products'    => $items,
                'total'       => $count,
                'page'        => 1,
                'perPage'     => max(1, $count),
                'lastPage'    => 1,
                'listQuery'   => $listQuery,
                'listTool'    => 'product_analytics',
                'listEyebrow' => $listEyebrow,
                'listTitle'   => $listTitle,
            ])->render(),
        ]), $message, ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_CARD, [
            'render_binding' => 'product-list',
        ]);
    }

    /**
     * @param list<int> $productIds
     * @return list<array<string, mixed>>
     */
    private function formatProductCardsInOrder(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->with(['descriptions', 'masterSku', 'brand', 'categories.descriptions', 'skus'])
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($productIds as $productId) {
            $product = $products->get($productId);
            if (! $product) {
                continue;
            }

            $row = ProductCardPresenter::format($product);
            if ($row === []) {
                continue;
            }

            $row['stock']  = $row['quantity'] ?? 0;
            $row['status'] = ($row['active'] ?? false) ? '在售' : '下架';
            if (is_array($row['brand'] ?? null)) {
                $row['brand'] = $row['brand']['name'] ?? '';
            }

            $items[] = $this->redactRow($row);
        }

        return $items;
    }

    private function periodLabel(string $period): string
    {
        return match ($period) {
            'week'  => '近7天',
            default => '近30天',
        };
    }

    private function salesWindowStart(string $period): mixed
    {
        return match ($period) {
            'week'  => now()->subDays(7),
            default => now()->subDays(30),
        };
    }
}
