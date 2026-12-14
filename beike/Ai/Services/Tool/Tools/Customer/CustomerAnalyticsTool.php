<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * 客户数据分析工具
 *
 * 提供客户总量统计、新增客户分析、高价值客户识别、客户分层分析等功能。
 */
class CustomerAnalyticsTool extends BaseTool
{
    public function description(): string
    {
        return '客户数据分析，包括客户统计、新增客户、高价值客户识别、客户分层等';
    }

    public function schema($schema): array
    {
        return [
            'metric' => $schema->string()
                ->description('分析指标：total, new, top, distribution')
                ->enum(['total', 'new', 'top', 'distribution'])
                ->default('total'),
            'period' => $schema->string()
                ->description('统计周期：today, week, month')
                ->enum(['today', 'week', 'month'])
                ->default('month'),
            'limit'  => $schema->integer()
                ->description('返回数量（用于 top 指标）')
                ->default(10),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $metric = $input['metric'] ?? 'total';
        $period = $input['period'] ?? 'month';
        $limit  = $this->normalizePagination(1, (int) ($input['limit'] ?? 10))['limit'];

        return match ($metric) {
            'total'        => $this->getTotalStats(),
            'new'          => $this->getNewCustomers($period),
            'top'          => $this->getTopCustomers($limit),
            'distribution' => $this->getCustomerDistribution(),
        };
    }

    private function getTotalStats(): mixed
    {
        $totalCustomers  = Customer::count();
        $activeCustomers = Customer::whereHas('orders', function ($query) {
            $query->whereIn('status', ['paid', 'shipped', 'completed']);
        })->count();

        return $this->toolResponse(true, [
            'total_customers'  => $totalCustomers,
            'active_customers' => $activeCustomers,
            'active_rate'      => $totalCustomers > 0 ? round(($activeCustomers / $totalCustomers) * 100, 2) : 0.0,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function getNewCustomers(string $period): mixed
    {
        $now       = now();
        $startDate = match ($period) {
            'today' => $now->copy()->startOfDay(),
            'week'  => $now->copy()->startOfWeek(),
            'month' => $now->copy()->startOfMonth(),
        };

        $newCustomers  = Customer::where('created_at', '>=', $startDate)->count();
        $previousStart = match ($period) {
            'today' => $now->copy()->startOfDay()->subDay(),
            'week'  => $now->copy()->startOfWeek()->subWeek(),
            'month' => $now->copy()->startOfMonth()->subMonth(),
        };
        $previousCount = Customer::whereBetween('created_at', [$previousStart, $startDate])->count();

        $changeRate = $previousCount > 0
            ? round((($newCustomers - $previousCount) / $previousCount) * 100, 2)
            : 0;

        return $this->toolResponse(true, [
            'period'          => $period,
            'new_customers'   => $newCustomers,
            'previous_period' => $previousCount,
            'change_rate'     => $changeRate,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function getTopCustomers(int $limit): mixed
    {
        $topCustomers = Customer::select('customers.id', 'customers.name', 'customers.email')
            ->selectRaw('COUNT(DISTINCT orders.id) as order_count')
            ->selectRaw('COALESCE(SUM(orders.total), 0) as total_spent')
            ->leftJoin('orders', function ($join) {
                $join->on('customers.id', '=', 'orders.customer_id')
                    ->whereIn('orders.status', ['paid', 'shipped', 'completed']);
            })
            ->groupBy('customers.id', 'customers.name', 'customers.email')
            ->having('order_count', '>', 0)
            ->orderByDesc('total_spent')
            ->limit($limit)
            ->get();

        return $this->toolResponse(true, [
            'customers' => $topCustomers->map(fn ($c) => [
                'id'          => $c->id,
                'name'        => $c->name,
                'email'       => $this->maskEmail($c->email),
                'order_count' => (int) $c->order_count,
                'total_spent' => round((float) $c->total_spent, 2),
            ])->toArray(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function getCustomerDistribution(): mixed
    {
        $distribution = DB::select("
            SELECT
                CASE
                    WHEN COALESCE(purchase_count, 0) = 0 THEN '未购买'
                    WHEN purchase_count = 1 THEN '购买1次'
                    WHEN purchase_count BETWEEN 2 AND 5 THEN '购买2-5次'
                    WHEN purchase_count BETWEEN 6 AND 10 THEN '购买6-10次'
                    ELSE '购买10次以上'
                END as segment,
                COUNT(*) as customer_count
            FROM customers
            LEFT JOIN (
                SELECT customer_id, COUNT(*) as purchase_count
                FROM orders
                WHERE status IN ('paid', 'shipped', 'completed')
                GROUP BY customer_id
            ) order_stats ON customers.id = order_stats.customer_id
            GROUP BY segment
            ORDER BY customer_count DESC
        ");

        return $this->toolResponse(true, [
            'distribution' => collect($distribution)->map(fn ($d) => [
                'segment'        => $d->segment,
                'customer_count' => (int) $d->customer_count,
            ])->toArray(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    public function getPermissionName(): string
    {
        return 'customer_read';
    }
}
