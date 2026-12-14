<?php

namespace Beike\Ai\Services\Tool\Tools\Customer;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Customer;
use Beike\Models\Order;
use Beike\Models\Rma;
use Beike\Models\RmaReason;
use Illuminate\Support\Facades\DB;

/**
 * 退款/退货处理工具
 *
 * 为客户订单创建退款/退货申请（RMA 记录）。
 */
class RefundProcessTool extends BaseTool
{
    public function description(): string
    {
        return '为订单创建退款/退货申请（RMA），支持指定退款原因、数量和金额';
    }

    public function schema($schema): array
    {
        return [
            'order_id' => $schema
                ->integer()
                ->description('订单 ID')
                ->required(),
            'reason' => $schema
                ->string()
                ->description('退款/退货原因')
                ->required(),
            'type' => $schema
                ->string()
                ->description('申请类型：refund（退款）、return（退货）')
                ->enum(['refund', 'return'])
                ->default('refund'),
            'product_id' => $schema
                ->integer()
                ->description('申请退款的商品 ID（不指定则整单退款）'),
            'quantity' => $schema
                ->integer()
                ->description('申请退款的商品数量（不指定则默认全部）')
                ->default(1),
            'amount' => $schema
                ->number()
                ->description('申请退款金额（不指定则按商品总价计算）'),
            'comment' => $schema
                ->string()
                ->description('补充说明'),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $orderId     = (int) ($input['order_id'] ?? 0);
        $reason      = (string) ($input['reason'] ?? '');
        $type        = (string) ($input['type'] ?? 'refund');
        $productId   = $input['product_id'] ?? null;
        $quantity    = (int) ($input['quantity'] ?? 1);
        $amount      = $input['amount'] ?? null;
        $comment     = (string) ($input['comment'] ?? '');

        // 验证订单
        $order = Order::query()
            ->select(['id', 'number', 'customer_id', 'shipping_telephone'])
            ->with(['orderProducts:id,order_id,product_id,name,product_sku,quantity,price'])
            ->find($orderId);
        if (! $order) {
            return $this->toolResponse(false, null, "订单不存在（ID: {$orderId}）", ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        // 获取客户信息
        $customer = Customer::query()
            ->select(['id', 'name', 'email'])
            ->find($order->customer_id);
        if (! $customer) {
            return $this->toolResponse(false, null, '订单关联的客户不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        // 确定退款商品
        $targetProducts = $order->orderProducts;
        if ($productId) {
            $targetProducts = $targetProducts->where('product_id', $productId);
            if ($targetProducts->isEmpty()) {
                return $this->toolResponse(false, null, "该订单中不存在指定商品（ID: {$productId}）", ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
            }
        }

        if ($targetProducts->isEmpty()) {
            return $this->toolResponse(false, null, '订单中没有可退款的商品', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $totalAmount = 0;
        $rmaItems    = [];

        foreach ($targetProducts as $product) {
            $itemQty = min($quantity, $product->quantity);
            $itemAmt = ($amount !== null) ? $amount : $product->price * $itemQty;

            $totalAmount += $itemAmt;
            $rmaItems[]  = [
                'order_product_id' => $product->id,
                'product_id'       => $product->product_id,
                'product_name'     => $product->name,
                'product_sku'      => $product->product_sku ?? '',
                'quantity'         => $itemQty,
                'amount'           => round($itemAmt, 2),
            ];
        }

        // 创建 RMA 记录
        $rmaReasonId = $this->resolveRmaReasonId($reason);
        $createdRmas = DB::transaction(function () use ($comment, $customer, $order, $reason, $rmaItems, $rmaReasonId, $type) {
            return collect($rmaItems)->map(function (array $item) use ($comment, $customer, $order, $reason, $rmaReasonId, $type) {
                return Rma::create([
                    'order_id'         => $order->id,
                    'order_product_id' => $item['order_product_id'],
                    'customer_id'      => $customer->id,
                    'name'             => $customer->name,
                    'email'            => $customer->email,
                    'telephone'        => $order->shipping_telephone ?? '',
                    'product_name'     => $item['product_name'],
                    'sku'              => $item['product_sku'],
                    'quantity'         => $item['quantity'],
                    'images'           => [],
                    'opened'           => false,
                    'rma_reason_id'    => $rmaReasonId,
                    'type'             => $type,
                    'status'           => 'pending',
                    'comment'          => $comment ?: $reason,
                    'express_com'      => '',
                    'express_no'       => '',
                ]);
            });
        });

        return $this->toolResponse(true, [
            'rma_id'       => $createdRmas->first()?->id,
            'rma_ids'      => $createdRmas->pluck('id')->all(),
            'order_id'     => $order->id,
            'order_number' => $order->number,
            'customer'     => [
                'id'    => $customer->id,
                'name'  => $customer->name,
                'email' => $this->maskEmail($customer->email),
            ],
            'type'         => $type,
            'status'       => 'pending',
            'reason'       => $reason,
            'comment'      => $comment,
            'items'        => $rmaItems,
            'total_amount' => round($totalAmount, 2),
            'created_at'   => $createdRmas->first()?->created_at?->format('Y-m-d H:i:s'),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    public function getPermissionName(): string
    {
        return 'customer_write';
    }

    protected function requiresConfirmation(array $input): bool
    {
        $orderId = (int) ($input['order_id'] ?? 0);
        $reason  = trim((string) ($input['reason'] ?? ''));

        if ($orderId <= 0 || $reason === '') {
            return false;
        }

        return Order::query()->whereKey($orderId)->exists();
    }

    protected function confirmationExtraItems(array $input): array
    {
        $items     = [];
        $orderId   = (int) ($input['order_id'] ?? 0);
        $type      = (string) ($input['type'] ?? 'refund');
        $productId = isset($input['product_id']) ? (int) $input['product_id'] : 0;
        $quantity  = isset($input['quantity']) ? (int) $input['quantity'] : 0;
        $amount    = isset($input['amount']) ? (float) $input['amount'] : null;
        $reason    = trim((string) ($input['reason'] ?? ''));

        if ($orderId > 0) {
            $order = Order::query()
                ->select(['id', 'number', 'customer_id'])
                ->find($orderId);

            if ($order) {
                $orderLabel = trim((string) $order->number);
                $items[]    = [
                    'label' => '目标订单',
                    'value' => $orderLabel !== '' ? "#{$order->id} / {$orderLabel}" : "#{$order->id}",
                ];

                $customer = Customer::query()
                    ->select(['id', 'name', 'email'])
                    ->find((int) $order->customer_id);
                if ($customer) {
                    $parts = array_values(array_filter([
                        trim((string) $customer->name),
                        trim((string) $customer->email),
                    ], static fn ($part) => $part !== ''));

                    $items[] = [
                        'label' => '目标客户',
                        'value' => "#{$customer->id}" . ($parts !== [] ? ' ' . implode(' / ', $parts) : ''),
                    ];
                }
            }
        }

        $items[] = [
            'label' => '申请类型',
            'value' => $type === 'return' ? '退货' : '退款',
        ];

        if ($productId > 0) {
            $items[] = [
                'label' => '商品ID',
                'value' => $productId,
            ];
        }

        if ($quantity > 0) {
            $items[] = [
                'label' => '申请数量',
                'value' => $quantity,
            ];
        }

        if ($amount !== null) {
            $items[] = [
                'label' => '申请金额',
                'value' => round($amount, 2),
            ];
        }

        if ($reason !== '') {
            $items[] = [
                'label' => '原因',
                'value' => $reason,
            ];
        }

        return $items;
    }

    protected function resolveRmaReasonId(string $reason): int
    {
        $localizedReason = trim($reason);
        $localeCode      = locale() ?: 'en';

        $existingReason = RmaReason::query()
            ->get()
            ->first(function (RmaReason $item) use ($localizedReason, $localeCode) {
                $names = json_decode((string) $item->name, true);

                return is_array($names) && (($names[$localeCode] ?? null) === $localizedReason);
            });

        if ($existingReason) {
            return (int) $existingReason->id;
        }

        $created = RmaReason::query()->create([
            'name' => json_encode([$localeCode => $localizedReason], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        return (int) $created->id;
    }
}
