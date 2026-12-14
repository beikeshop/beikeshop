<?php

namespace Beike\Ai\Services\Tool\Tools\Order;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Order;
use Beike\Services\ShipmentService;
use Beike\Services\StateMachineService;

class OrderStatusUpdateTool extends BaseTool
{
    /**
     * 工具所需的权限名称
     */
    protected ?string $requiredPermission = 'order_write';

    public function description(): string
    {
        return '修改订单状态，支持发货信息填写和可选的客户通知';
    }

    public function schema($schema): array
    {
        return [
            'order_id'       => $schema->integer()->description('订单ID（与订单号二选一）'),
            'order_number'   => $schema->string()->description('订单号（与订单ID二选一，用户常提供订单号）'),
            'status'         => $schema->string()
                ->description('目标状态：paid, shipped, completed, cancelled, refunding')
                ->enum(['paid', 'shipped', 'completed', 'cancelled', 'refunding'])
                ->required(),
            'comment'        => $schema->string()->description('操作备注'),
            'notify'         => $schema->boolean()->description('是否通知客户')->default(false),
            'express_code'   => $schema->string()->description('快递公司代码（shipped 状态时使用）'),
            'express_number' => $schema->string()->description('快递单号（shipped 状态时使用）'),
        ];
    }

    protected function doHandle(array $input): mixed
    {
        $orderId       = (int) ($input['order_id'] ?? 0);
        $orderNumber   = trim((string) ($input['order_number'] ?? ''));
        $status        = (string) ($input['status'] ?? '');
        $comment       = (string) ($input['comment'] ?? '');
        $notify        = (bool) ($input['notify'] ?? false);
        $expressCode   = (string) ($input['express_code'] ?? '');
        $expressNumber = (string) ($input['express_number'] ?? '');

        $order = $this->resolveOrder($orderId, $orderNumber);

        if (! $order) {
            return $this->toolResponse(false, null, '订单不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $stateMachine    = StateMachineService::getInstance($order);
        $nextStatuses    = $stateMachine->nextBackendStatuses();
        $allowedStatuses = collect($nextStatuses)->pluck('status')->toArray();

        if (! in_array($status, $allowedStatuses, true)) {
            return $this->toolResponse(false, [
                'current_status'   => $order->status,
                'allowed_statuses' => $nextStatuses,
            ], '状态流转不合法', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $shipment = [];
        if ($status === 'shipped' && $expressCode && $expressNumber) {
            $shipment = ShipmentService::handleShipment($expressCode, $expressNumber);
        }

        $oldStatus = $order->status;

        try {
            $stateMachine
                ->setShipment($shipment)
                ->changeStatus($status, $comment, $notify);
        } catch (\Exception $e) {
            return $this->toolResponse(false, null, $e->getMessage(), ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return $this->toolResponse(true, [
            'order_id'      => $order->id,
            'order_number'  => $order->number,
            'old_status'    => $oldStatus,
            'new_status'    => $status,
        ], '订单状态已更新', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    private function resolveOrder(int $orderId, string $orderNumber): ?Order
    {
        if ($orderId > 0) {
            return Order::find($orderId);
        }

        if ($orderNumber !== '') {
            return Order::query()->where('number', $orderNumber)->first();
        }

        return null;
    }
}
