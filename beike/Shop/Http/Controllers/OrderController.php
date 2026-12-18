<?php

/**
 * OrderController.php
 *
 * @copyright  2023 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2023-06-06 10:47:27
 * @modified   2023-06-06 10:47:27
 */

namespace Beike\Shop\Http\Controllers;

use Beike\Repositories\OrderRepo;
use Beike\Shop\Services\OrderAuthorizationService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function show(Request $request, string $number)
    {
        $order = OrderRepo::getOrderByNumber($number);
        abort_if($order === null, 404);

        $canManageOrder = OrderAuthorizationService::canManageWebOrder($order);
        abort_unless($canManageOrder || (! $order->customer_id && $request->hasValidRelativeSignature()), 404);

        $data                   = hook_filter('order.show.data', ['order' => $order, 'html_items' => []]);
        $data['canManageOrder'] = $canManageOrder;

        return response()->view('order_info', $data, 200, [
            'Cache-Control'   => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
