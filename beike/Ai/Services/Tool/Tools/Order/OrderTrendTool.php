<?php

namespace Beike\Ai\Services\Tool\Tools\Order;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Order;
use Beike\Models\OrderProduct;
use Illuminate\Support\Facades\DB;

/**
 * 销售趋势分析工具
 *
 * 分析销售趋势，包括每日/每周销售额趋势和热销商品排行。
 * 支持按周或月统计，可按天或周粒度聚合。
 */
class OrderTrendTool extends BaseTool
{
    public function description(): string
    {
        return '分析销售趋势，包括每日/每周销售额趋势和热销商品排行';
    }

    public function schema($schema): array
    {
        return [
            'period' => $schema->string()
                ->description('统计周期：week, month')
                ->enum(['week', 'month'])
                ->default('week'),
            'granularity' => $schema->string()
                ->description('粒度：day, week')
                ->enum(['day', 'week'])
                ->default('day'),
            'metric' => $schema->string()
                ->description('分析指标：sales_trend, top_products')
                ->enum(['sales_trend', 'top_products'])
                ->default('sales_trend'),
            'limit' => $schema->integer()
                ->description('返回数量（用于 top_products）')
                ->default(10),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $period = $input['period'] ?? 'week';
        $metric = $input['metric'] ?? 'sales_trend';
        $limit  = $this->normalizePagination(1, (int) ($input['limit'] ?? 10))['limit'];

        return match ($metric) {
            'sales_trend'  => $this->getSalesTrend($period, $input['granularity'] ?? 'day'),
            'top_products' => $this->getTopProducts($limit),
        };
    }

    private function getSalesTrend(string $period, string $granularity): mixed
    {
        $startDate = match ($period) {
            'week'  => now()->subDays(7),
            'month' => now()->subDays(30),
        };

        [$groupExpression, $orderExpression] = $this->trendGroupingExpressions($granularity);

        $trend = Order::where('created_at', '>=', $startDate)
            ->whereIn('status', ['paid', 'shipped', 'completed'])
            ->select(
                DB::raw("{$groupExpression} as date"),
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total) as total_amount')
            )
            ->groupByRaw($groupExpression)
            ->orderByRaw($orderExpression)
            ->get()
            ->map(fn ($row) => [
                'date'         => $row->date,
                'order_count'  => (int) $row->order_count,
                'total_amount' => round((float) $row->total_amount, 2),
            ])
            ->values()
            ->toArray();

        return $this->toolResponse(true, [
            'period'      => $period,
            'granularity' => $granularity,
            'trend'       => $trend,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function getTopProducts(int $limit): mixed
    {
        $startDate = now()->subDays(30);

        $topProducts = OrderProduct::select(
            'product_id',
            'name',
            DB::raw('SUM(quantity) as total_quantity'),
            DB::raw('SUM(quantity * price) as total_amount')
        )
            ->whereHas('order', function ($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate)
                    ->whereIn('status', ['paid', 'shipped', 'completed']);
            })
            ->groupBy('product_id', 'name')
            ->orderByDesc('total_quantity')
            ->limit($limit)
            ->get();

        return $this->toolResponse(true, [
            'period'   => 'last_30_days',
            'products' => $topProducts->map(fn ($p) => [
                'product_id'    => $p->product_id,
                'name'          => $p->name,
                'quantity_sold' => (int) $p->total_quantity,
                'total_amount'  => (float) $p->total_amount,
            ])->toArray(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    /**
     * @return array{0:string,1:string}
     */
    private function trendGroupingExpressions(string $granularity): array
    {
        if ($granularity !== 'week') {
            return [
                'DATE(created_at)',
                'DATE(created_at) ASC',
            ];
        }

        $driver = DB::connection()->getDriverName();

        return match ($driver) {
            'mysql', 'mariadb' => [
                "DATE_FORMAT(created_at, '%x-W%v')",
                'MIN(created_at) ASC',
            ],
            'pgsql' => [
                "TO_CHAR(created_at, 'IYYY-\"W\"IW')",
                'MIN(created_at) ASC',
            ],
            default => [
                "strftime('%Y-W%W', created_at)",
                'MIN(created_at) ASC',
            ],
        };
    }
}
