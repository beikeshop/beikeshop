<?php

/**
 * AuthController.php
 *
 * @copyright  2023 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2023-04-11 17:44:26
 * @modified   2023-04-11 17:44:26
 */

namespace Beike\ShopAPI\Controllers;

use App\Http\Controllers\Controller;
use Beike\Models\Customer;
use Beike\Repositories\CartRepo;
use Beike\Shop\Http\Requests\RegisterRequest;
use Beike\Shop\Http\Resources\CustomerResource;
use Beike\Shop\Services\AccountService;

class AuthController extends Controller
{
    /**
     * Create a new AuthController instance.
     *
     * @return void
     */
    public function __construct()
    {
        // $this->middleware('auth:api', ['except' => ['login']]);
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->only('email', 'password');
        $data['ip']         = $request->ip();
        $data['user_agent'] = $request->userAgent();

        AccountService::register($data);

        if (! $token = auth('api_customer')->attempt($request->only('email', 'password'))) {
            return response()->json(['error' => trans('auth.failed')], 401);
        }

        $customer = auth('api_customer')->user();
        $cid      = request('cid') ?? '';

        if (! empty($cid)) {
            // 确保 $cid 的唯一性
            Customer::where('cid', $cid)->where('id', '!=', $customer->id)->update(['cid' => null]);

            $customer->cid = $cid;
            $customer->save();
        }

        return $this->respondWithToken($token);
    }

    /**
     * Get a JWT via given credentials.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function login()
    {
        $credentials = request(['email', 'password']);

        $guestCartProduct       = CartRepo::allCartProducts(0);
        if (! $token = auth('api_customer')->attempt($credentials)) {
            return response()->json(['error' => trans('auth.failed')], 401);
        }

        $customer = auth('api_customer')->user();
        $cid      = request('cid') ?? '';

        if (! empty($cid)) {
            // 确保 $cid 的唯一性
            Customer::where('cid', $cid)->where('id', '!=', $customer->id)->update(['cid' => null]);

            $customer->cid = $cid;
            $customer->save();
        }

        CartRepo::mergeGuestCart($customer, $guestCartProduct);

        return $this->respondWithToken($token);
    }

    /**
     * Get the authenticated User.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        $customer = auth('api_customer')->user();

        if (empty($customer)) {
            return json_fail(trans('auth.empty_customer'), [], 401);
        }

        return response()->json(new CustomerResource($customer));
    }

    /**
     * Log the user out (Invalidate the token).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout()
    {
        auth('api_customer')->logout();

        return response()->json(['message' => trans('logout_success')]);
    }

    /**
     * APP端第三方登录 (Google/Facebook/Apple等)
     * 前端通过uni.login获取授权信息后提交
     */
    public function socialLogin()
    {
        $provider = request('provider');
        $uid      = request('uid');
        $email    = request('email', '');
        $name     = request('firstname', '');
        $avatar   = request('avatar', '');
        $unionid  = request('unionid', '');
        $token    = request('access_token', '');

        if (empty($provider) || empty($uid)) {
            return json_fail('Missing required params: provider, uid', [], 422);
        }

        // 查找已有的social绑定
        $social = \Plugin\Social\Models\CustomerSocial::query()
            ->where('provider', $provider)
            ->where('user_id', $uid)
            ->first();

        if ($social && $social->customer) {
            $customer = $social->customer;
        } else {
            $email = $email ?: strtolower(\Illuminate\Support\Str::random(8)) . "@{$provider}.com";
            $customer = Customer::query()->where('email', $email)->first();

            if (empty($customer)) {
                $customer = AccountService::register([
                    'from'   => $provider,
                    'email'  => $email,
                    'name'   => $name ?: explode('@', $email)[0],
                    'avatar' => $avatar,
                ]);
            }

            \Plugin\Social\Models\CustomerSocial::query()->create([
                'customer_id'  => $customer->id,
                'provider'     => $provider,
                'user_id'      => $uid,
                'union_id'     => $unionid ?? '',
                'access_token' => $token ?? '',
                'extra'        => json_encode(['unionid' => $unionid]),
            ]);
        }

        $guestCartProduct = CartRepo::allCartProducts(0);
        $jwtToken = auth('api_customer')->login($customer);

        $cid = request('cid', '');
        if (!empty($cid)) {
            Customer::where('cid', $cid)->where('id', '!=', $customer->id)->update(['cid' => null]);
            $customer->cid = $cid;
            $customer->save();
        }

        CartRepo::mergeGuestCart($customer, $guestCartProduct);

        return $this->respondWithToken($jwtToken);
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        return $this->respondWithToken(auth('api_customer')->refresh());
    }

    /**
     * Get the token array structure.
     *
     * @param string $token
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function respondWithToken($token)
    {
        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => auth('api_customer')->factory()->getTTL() * 120,
        ]);
    }
}
