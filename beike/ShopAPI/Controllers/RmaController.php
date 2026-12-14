<?php

/**
 * RmaController.php
 *
 * @copyright  2023 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2023-08-16 15:16:54
 * @modified   2023-08-16 15:16:54
 */

namespace Beike\ShopAPI\Controllers;

use App\Http\Controllers\Controller;
use Beike\Models\Rma;
use Beike\Repositories\RmaRepo;
use Beike\Shop\Http\Requests\RmaRequest;
use Beike\Shop\Http\Resources\RmaDetail;
use Beike\Shop\Services\RmaService;
use Illuminate\Http\JsonResponse;

class RmaController extends Controller
{
    /**
     * RMA List
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $customer = current_customer();
        if (empty($customer)) {
            return json_fail('empty customer');
        }

        $rmaList = RmaRepo::listByCustomer($customer);

        return json_success(trans('common.get_success'), $rmaList);
    }

    /**
     * @param Rma $rma
     * @return JsonResponse
     * @throws \Exception
     */
    public function show(Rma $rma): JsonResponse
    {
        try {
            $customer = current_customer();
            if (empty($customer)) {
                throw new \Exception('Empty customer');
            }
            if ($rma->customer_id != $customer->id) {
                throw new \Exception('Rma dose not belong to customer');
            }
            $rmaData = new RmaDetail($rma);

            return json_success(trans('common.get_success'), $rmaData);
        } catch (\Exception $e) {
            return json_fail($e->getMessage());
        }
    }

    /**
     * @param RmaRequest $request
     * @return JsonResponse
     */
    public function store(RmaRequest $request): JsonResponse
    {
        $quantity       = $request->input('quantity');
        $orderProductId = $request->input('order_product_id');

        $orderProduct = RmaService::findCustomerOrderProduct($orderProductId);
        if (! $orderProduct) {
            return json_fail('Order product dose not belong to customer', [], 404);
        }

        $rmaQuantity  = RmaRepo::getRmaQuantity($orderProductId);
        if ($quantity > $orderProduct->quantity - $rmaQuantity) {
            return json_fail(trans('rma.quantity_error'));
        }

        $rma = RmaService::createFromShop($request->only('order_product_id', 'quantity', 'opened', 'rma_reason_id', 'type', 'comment', 'images'));

        return json_success(trans('common.success'), $rma);
    }

    /**
     * 标记RMA为已发货
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsShipped(Rma $rma)
    {
        $express_com = request()->input('express_com');
        $express_no  = request()->input('express_no');
        if (empty($express_com) || empty($express_no)) {
            return json_fail(trans('shop/account/rma.please_fill_required_fields'));
        }

        if ($rma->status !== 'approved') {
            return json_fail(trans('shop/account/rma.update_failed'));
        }

        $rma->update([
            'express_com' => $express_com,
            'express_no'  => $express_no,
        ]);

        RmaRepo::addHistory($rma, [
            'status'  => 'shipped',
            'notify'  => 0,
            'comment' => trans('mail.rma_customer_shipped_comment', [
                'express_com' => $express_com,
                'express_no'  => $express_no,
            ]),
        ]);
        $rma->notifyAlertShippedRma();

        return json_success(trans('common.success'));
    }
}
