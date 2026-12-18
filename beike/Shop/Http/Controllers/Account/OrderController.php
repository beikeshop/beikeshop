<?php

/**
 * OrderController.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-07-05 10:29:07
 * @modified   2022-07-05 10:29:07
 */

namespace Beike\Shop\Http\Controllers\Account;

use Beike\Repositories\OrderRepo;
use Beike\Services\StateMachineService;
use Beike\Shop\Http\Controllers\Controller;
use Beike\Shop\Http\Resources\Account\OrderSimpleList;
use Beike\Shop\Services\OrderAuthorizationService;
use Beike\Shop\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * 获取当前客户订单列表
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $filters = [
            'customer' => current_customer(),
            'status'   => $request->get('status'),
        ];
        $orders = OrderRepo::filterOrders($filters);
        $data   = [
            'orders' => OrderSimpleList::collection($orders),
        ];

        return view('account/order', $data);
    }

    /**
     * 获取当前客户订单列表
     *
     * @param Request $request
     * @param         $number
     * @return View
     */
    public function show(Request $request, $number): View
    {
        $customer = current_customer();
        $order    = OrderRepo::getOrderByNumber($number, $customer);
        $data     = hook_filter('account.order.show.data', ['order' => $order, 'html_items' => []]);

        return view('account/order_info', $data);
    }

    /**
     * 订单支付页面
     *
     * @param $number
     * @return mixed
     * @throws \Exception
     */
    public function pay($number)
    {
        $order = OrderRepo::getOrderByNumber($number);
        abort_unless($order && OrderAuthorizationService::canManageWebOrder($order), 404);

        try {
            hook_action('account.order.pay.before', ['order' => $order]);

            return (new PaymentService($order))->pay();
        } catch (\Exception $e) {
            return redirect(shop_route('account.order.show', $number))->withErrors($e->getMessage());
        }
    }

    /**
     * 完成订单
     *
     * @param $number
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function complete($number)
    {
        $order = OrderRepo::getOrderByNumber($number);
        abort_unless($order && OrderAuthorizationService::canManageWebOrder($order), 404);

        $comment = trans('shop/order.confirm_order');
        StateMachineService::getInstance($order)->changeStatus(StateMachineService::COMPLETED, $comment);

        return json_success(trans('shop/account/order.completed'));
    }

    /**
     * 取消订单
     *
     * @param $number
     * @return array
     * @throws \Exception
     */
    public function cancel($number)
    {
        $order = OrderRepo::getOrderByNumber($number);
        abort_unless($order && OrderAuthorizationService::canManageWebOrder($order), 404);

        $comment = trans('shop/order.cancel_order');
        if ($order->status == StateMachineService::PAID) {
            StateMachineService::getInstance($order)->changeStatus(StateMachineService::REFUNDING, $comment);
        } else {
            StateMachineService::getInstance($order)->changeStatus(StateMachineService::CANCELLED, $comment);
        }

        return json_success(trans('shop/account/order.cancelled'));
    }
}
