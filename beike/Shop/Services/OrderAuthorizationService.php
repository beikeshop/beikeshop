<?php

namespace Beike\Shop\Services;

use Beike\Models\Order;
use Beike\Repositories\OrderRepo;
use Illuminate\Support\Facades\URL;

class OrderAuthorizationService
{
    public static function canManageWebOrder(Order $order): bool
    {
        return $order->customer_id
            ? (int) current_customer()?->id === (int) $order->customer_id
            : OrderRepo::isGuestOrderAuthorized($order);
    }

    public static function mailOrderUrl(Order $order): string
    {
        if ($order->customer_id) {
            return shop_route('account.order.show', $order->number);
        }

        $path = URL::signedRoute('shop.orders.show', ['number' => $order->number], absolute: false);

        return url($path);
    }
}
