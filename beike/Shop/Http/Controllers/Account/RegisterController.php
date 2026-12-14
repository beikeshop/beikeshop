<?php

/**
 * LoginController.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-06-22 20:22:54
 * @modified   2022-06-22 20:22:54
 */

namespace Beike\Shop\Http\Controllers\Account;

use Beike\Models\Customer;
use Beike\Repositories\CartRepo;
use Beike\Shop\Http\Controllers\Controller;
use Beike\Shop\Http\Requests\RegisterRequest;
use Beike\Shop\Services\AccountService;

class RegisterController extends Controller
{
    public function index()
    {
        return redirect(shop_route('login.index'));
    }

    public function store(RegisterRequest $request)
    {
        $data = $request->only('email', 'password');
        $data['ip']         = $request->ip();
        $data['user_agent'] = $request->userAgent();

        $customer               = AccountService::register($data);
        $guestCartProduct       = CartRepo::allCartProducts(0);
        auth(Customer::AUTH_GUARD)->attempt($request->only('email', 'password'));
        CartRepo::mergeGuestCart($customer, $guestCartProduct);

        if ($customer->status == 'approved') {
            return json_success(trans('shop/login.register_success'));
        }

        return json_fail(trans('shop/login.should_be_approved'));

    }
}
