<?php

namespace Beike\Ai\Services;

use Beike\Ai\Support\AiPermissionChecker;
use Beike\Models\AdminUser;
use Beike\Models\Order;
use Beike\Models\ProductSku;
use Beike\Services\StateMachineService;

/**
 * Builds real widget notification payloads for the AI drawer badge.
 */
class AiWidgetNotificationService
{
    public function __construct(
        private AiPermissionChecker $permissionChecker,
    ) {}

    /**
     * @return array{count: int, notifications: array<int, array<string, mixed>>}
     */
    public function buildForUser(?AdminUser $user): array
    {
        if (! $user) {
            return [
                'count'         => 0,
                'notifications' => [],
            ];
        }

        $notifications = [];
        $threshold     = (int) config('ai.notifications.low_stock_threshold', 10);

        if ($this->canSeeInventoryAlerts($user)) {
            $lowStockCount = ProductSku::query()
                ->where('quantity', '<=', $threshold)
                ->whereHas('product', static fn ($query) => $query->where('active', true))
                ->count();

            if ($lowStockCount > 0) {
                $notifications[] = [
                    'id'      => 'low_stock',
                    'type'    => 'inventory',
                    'title'   => '库存预警',
                    'message' => "{$lowStockCount} 个 SKU 库存低于 {$threshold}",
                    'time'    => now()->diffForHumans(),
                    'count'   => $lowStockCount,
                ];
            }
        }

        if ($this->canSeeOrderAlerts($user)) {
            $pendingOrders = Order::query()
                ->where('status', StateMachineService::UNPAID)
                ->count();

            if ($pendingOrders > 0) {
                $notifications[] = [
                    'id'      => 'pending_orders',
                    'type'    => 'orders',
                    'title'   => '待支付订单',
                    'message' => "有 {$pendingOrders} 个订单待支付",
                    'time'    => now()->diffForHumans(),
                    'count'   => $pendingOrders,
                ];
            }
        }

        return [
            'count'         => count($notifications),
            'notifications' => array_values($notifications),
        ];
    }

    private function canSeeInventoryAlerts(AdminUser $user): bool
    {
        return $user->is_root
            || $this->permissionChecker->canAccessAgent($user, 'product-catalog')
            || $this->permissionChecker->canAccessAgent($user, 'inventory');
    }

    private function canSeeOrderAlerts(AdminUser $user): bool
    {
        return $user->is_root
            || $this->permissionChecker->canAccessAgent($user, 'order-analysis')
            || $this->permissionChecker->canAccessAgent($user, 'sales');
    }
}
