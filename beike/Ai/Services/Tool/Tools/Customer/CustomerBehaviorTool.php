<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;
use Beike\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * 客户行为分析工具
 *
 * 分析客户购买历史、购买频率、产品偏好等行为特征。
 */
class CustomerBehaviorTool extends BaseTool
{
    public function description(): string
    {
        return '分析客户购买行为，包括订单历史、购买频率、产品偏好等';
    }

    public function schema($schema): array
    {
        return [
            'customer_id' => $schema->integer()->description('客户ID')->required(),
            'metric'      => $schema->string()
                ->description('分析指标：history, frequency, preference')
                ->enum(['history', 'frequency', 'preference'])
                ->default('history'),
            'limit'       => $schema->integer()
                ->description('返回订单数量限制（用于 history）')
                ->default(10),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $customerId = $input['customer_id'];
        $metric     = $input['metric'] ?? 'history';

        $customer = Customer::find($customerId);
        if (! $customer) {
            return $this->toolResponse(false, null, '客户不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return match ($metric) {
            'history'    => $this->getPurchaseHistory($customer, $input['limit'] ?? 10),
            'frequency'  => $this->getPurchaseFrequency($customer),
            'preference' => $this->getProductPreference($customer),
        };
    }

    private function getPurchaseHistory(Customer $customer, int $limit): mixed
    {
        $totalOrders = Order::where('customer_id', $customer->id)->count();

        $orders = Order::where('customer_id', $customer->id)
            ->select(['id', 'number', 'total', 'status', 'created_at'])
            ->with(['orderProducts:id,order_id,name,quantity,price'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return $this->toolResponse(true, [
            'customer'    => [
                'id'    => $customer->id,
                'name'  => $customer->name,
                'email' => $this->maskEmail($customer->email),
            ],
            'order_count' => $totalOrders,
            'orders'      => $orders->map(fn ($order) => [
                'id'         => $order->id,
                'number'     => $order->number,
                'total'      => $order->total,
                'status'     => $order->status,
                'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                'products'   => $order->orderProducts->map(fn ($p) => [
                    'name'     => $p->name,
                    'quantity' => $p->quantity,
                    'price'    => $p->price,
                ])->toArray(),
            ])->toArray(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function getPurchaseFrequency(Customer $customer): mixed
    {
        $orders = Order::where('customer_id', $customer->id)
            ->whereIn('status', ['paid', 'shipped', 'completed'])
            ->orderBy('created_at', 'asc')
            ->get();

        if ($orders->count() < 2) {
            return $this->toolResponse(true, [
                'customer_id'             => $customer->id,
                'total_orders'            => $orders->count(),
                'avg_days_between_orders' => null,
                'first_order'             => $orders->first()?->created_at?->format('Y-m-d'),
                'last_order'              => $orders->last()?->created_at?->format('Y-m-d'),
            ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
        }

        $totalDays = $orders->first()->created_at->diffInDays($orders->last()->created_at);
        $avgDays   = $totalDays / ($orders->count() - 1);

        return $this->toolResponse(true, [
            'customer_id'             => $customer->id,
            'total_orders'            => $orders->count(),
            'avg_days_between_orders' => round($avgDays, 1),
            'first_order'             => $orders->first()->created_at->format('Y-m-d'),
            'last_order'              => $orders->last()->created_at->format('Y-m-d'),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function getProductPreference(Customer $customer): mixed
    {
        $preferences = DB::table('order_products')
            ->join('orders', 'orders.id', '=', 'order_products.order_id')
            ->where('orders.customer_id', $customer->id)
            ->whereIn('orders.status', ['paid', 'shipped', 'completed'])
            ->select(
                'order_products.product_id',
                'order_products.name',
                DB::raw('COUNT(*) as purchase_count'),
                DB::raw('SUM(order_products.quantity) as total_quantity'),
            )
            ->groupBy('order_products.product_id', 'order_products.name')
            ->orderByDesc('purchase_count')
            ->limit(10)
            ->get();

        return $this->toolResponse(true, [
            'customer_id' => $customer->id,
            'preferences' => $preferences->map(fn ($p) => [
                'product_id'     => $p->product_id,
                'name'           => $p->name,
                'purchase_count' => (int) $p->purchase_count,
                'total_quantity' => (int) $p->total_quantity,
            ])->toArray(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    public function getPermissionName(): string
    {
        return 'customer_read';
    }
}
