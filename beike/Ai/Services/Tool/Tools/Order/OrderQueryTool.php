<?php

namespace Beike\Ai\Services\Tool\Tools\Order;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Order;

/**
 * 订单查询工具
 *
 * 支持按订单ID、订单号、日期范围、订单状态等条件查询订单列表或单个订单详情。
 * 返回数据包含订单基本信息、客户信息和商品列表。
 */
class OrderQueryTool extends BaseTool
{
    public function description(): string
    {
        return '查询订单列表或订单详情，支持按日期、状态、订单号筛选';
    }

    public function schema($schema): array
    {
        return [
            'order_id'     => $schema->integer()->description('订单ID（查询单个订单时使用）'),
            'order_number' => $schema->string()->description('订单号'),
            'status'       => $schema->string()
                ->description('订单状态：unpaid, paid, shipped, completed, cancelled')
                ->enum(['unpaid', 'paid', 'shipped', 'completed', 'cancelled']),
            'start_date' => $schema->string()->description('开始日期（YYYY-MM-DD）'),
            'end_date'   => $schema->string()->description('结束日期（YYYY-MM-DD）'),
            'page'       => $schema->integer()->description('页码')->default(1),
            'limit'      => $schema->integer()->description('每页数量')->default(20),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $orderId     = $input['order_id']     ?? null;
        $orderNumber = $input['order_number'] ?? null;

        // 查询单个订单
        if ($orderId || $orderNumber) {
            return $this->querySingleOrder($orderId, $orderNumber);
        }

        // 查询订单列表
        return $this->queryOrderList($input);
    }

    private function querySingleOrder(?int $orderId, ?string $orderNumber): mixed
    {
        $query = Order::query()
            ->select([
                'id',
                'number',
                'customer_id',
                'total',
                'currency_code',
                'currency_value',
                'status',
                'created_at',
            ])
            ->with([
                'customer:id,name,email',
                'orderProducts:id,order_id,name,quantity,price',
            ]);

        if ($orderId) {
            $query->where('id', $orderId);
        }

        if ($orderNumber) {
            $query->where('number', $orderNumber);
        }

        $order = $query->first();

        if (! $order) {
            return $this->toolResponse(false, null, '未找到指定订单', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return $this->toolResponse(true, [
            'id'       => $order->id,
            'number'   => $order->number,
            'customer' => [
                'id'    => $order->customer_id,
                'name'  => $order->customer?->name  ?? '',
                'email' => $order->customer?->email ?? '',
            ],
            'total'      => currency_format($order->total, $order->currency_code, $order->currency_value),
            'status'     => $order->status,
            'created_at' => $order->created_at->format('Y-m-d H:i:s'),
            'products'   => $order->orderProducts->map(fn ($p) => [
                'name'     => $p->name,
                'quantity' => $p->quantity,
                'price'    => currency_format($p->price, $order->currency_code, $order->currency_value),
            ])->toArray(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_CARD);
    }

    private function queryOrderList(array $input): mixed
    {
        $query = Order::query()
            ->select([
                'id',
                'number',
                'customer_id',
                'customer_name',
                'total',
                'currency_code',
                'currency_value',
                'status',
                'created_at',
            ])
            ->with(['customer:id,name']);

        // 日期筛选
        if (! empty($input['start_date'])) {
            $query->where('created_at', '>=', $input['start_date']);
        }

        if (! empty($input['end_date'])) {
            $query->where('created_at', '<=', $input['end_date'] . ' 23:59:59');
        }

        // 状态筛选
        if (! empty($input['status'])) {
            $query->where('status', $input['status']);
        }

        // 分页
        $pagination = $this->normalizePagination(
            (int) ($input['page'] ?? 1),
            (int) ($input['limit'] ?? 20)
        );

        $orders = $query->orderByDesc('created_at')
            ->paginate($pagination['limit'], ['*'], 'page', $pagination['page']);

        return $this->toolResponse(true, [
            'items'     => collect($orders->items())
                ->map(fn (Order $order) => $this->formatListItem($order))
                ->values()
                ->toArray(),
            'total'     => $orders->total(),
            'page'      => $orders->currentPage(),
            'last_page' => $orders->lastPage(),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TABLE);
    }

    private function formatListItem(Order $order): array
    {
        $customerName = trim((string) ($order->customer?->name ?? ($order->customer_name ?? '')));

        return [
            'id'          => $order->id,
            'number'      => $order->number,
            'customer'    => $customerName !== '' ? $customerName : ('#' . (int) $order->customer_id),
            'total'       => currency_format($order->total, $order->currency_code, $order->currency_value),
            'status'      => $order->status,
            'created_at'  => $order->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
