<?php

namespace Beike\Ai\Services\Tool\Tools\Order;

use Beike\Admin\Services\DashboardService;
use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Order;

/**
 * 订单统计分析工具
 *
 * 获取订单统计数据，包括销售额、订单数、转化率等指标。
 * 支持按今天、本周、本月统计。
 */
class OrderAnalyticsTool extends BaseTool
{
    public function description(): string
    {
        return '获取订单统计数据，包括销售额、订单数、转化率等指标';
    }

    public function schema($schema): array
    {
        return [
            'period' => $schema->string()
                ->description('统计周期：today, week, month')
                ->enum(['today', 'week', 'month'])
                ->default('today'),
            'metric' => $schema->string()
                ->description('统计指标：sales, orders, conversion_rate, all')
                ->enum(['sales', 'orders', 'conversion_rate', 'all'])
                ->default('all'),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $period = $input['period'] ?? 'today';
        $metric = $input['metric'] ?? 'all';

        $dateRange = $this->getDateRange($period);

        $result = [];

        if ($metric === 'all' || $metric === 'orders') {
            $result['order_count'] = $this->getOrderCount($dateRange);
        }

        if ($metric === 'all' || $metric === 'sales') {
            $result += $this->getSalesStats($dateRange);
        }

        if ($metric === 'all' || $metric === 'conversion_rate') {
            $result['conversion_rate'] = $this->getConversionRate($period);
        }

        $result['period']     = $period;
        $result['date_range'] = $dateRange;

        return $this->toolResponse(true, $result, '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function getDateRange(string $period): array
    {
        $now = now();

        return match ($period) {
            'today' => [
                'start' => $now->copy()->startOfDay()->toDateTimeString(),
                'end'   => $now->copy()->endOfDay()->toDateTimeString(),
            ],
            'week' => [
                'start' => $now->copy()->startOfWeek()->toDateTimeString(),
                'end'   => $now->copy()->endOfWeek()->toDateTimeString(),
            ],
            'month' => [
                'start' => $now->copy()->startOfMonth()->toDateTimeString(),
                'end'   => $now->copy()->endOfMonth()->toDateTimeString(),
            ],
        };
    }

    private function getOrderCount(array $dateRange): int
    {
        return Order::whereBetween('created_at', [
            $dateRange['start'],
            $dateRange['end'],
        ])->count();
    }

    private function getSalesStats(array $dateRange): array
    {
        $sales = Order::whereBetween('created_at', [
            $dateRange['start'],
            $dateRange['end'],
        ])
            ->whereIn('status', ['paid', 'shipped', 'completed'])
            ->selectRaw('COALESCE(SUM(total), 0) as total_amount, COUNT(*) as order_count')
            ->toBase()
            ->first();

        return [
            'total_amount'        => (float) $sales->total_amount,
            'average_order_value' => $sales->order_count > 0
                ? round($sales->total_amount / $sales->order_count, 2)
                : 0,
        ];
    }

    private function getConversionRate(string $period): array
    {
        try {
            $dashboardService = new DashboardService;
            $stats            = $dashboardService->getBasicStats($period);

            $visitorToPurchase = $stats['conversion']['visitor-to-purchase']['rate'] ?? 0;
            $visitorToCart     = $stats['conversion']['visitor-to-cart']['rate']     ?? 0;
            $cartToPurchase    = $stats['conversion']['cart-to-purchase']['rate']    ?? 0;
        } catch (\Throwable) {
            $visitorToPurchase = 0;
            $visitorToCart     = 0;
            $cartToPurchase    = 0;
        }

        return [
            'visitor_to_purchase' => $visitorToPurchase,
            'visitor_to_cart'     => $visitorToCart,
            'cart_to_purchase'    => $cartToPurchase,
        ];
    }
}
