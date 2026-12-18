<?php

/**
 * CartService.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-01-05 10:12:57
 * @modified   2022-01-05 10:12:57
 */

namespace Beike\Shop\Services;

use Beike\Models\Customer;
use Beike\Repositories\CustomerRepo;
use Beike\Services\PasswordResetService;
use Illuminate\Validation\ValidationException;

class AccountService
{
    /**
     * 注册用户
     *
     * @param array $data // ['email', 'password']
     * @return mixed
     */
    public static function register(array $data)
    {
        $customerApproved            = system_setting('base.customer_approved', 0); // approve_customer为是否需要审核客户

        $data['customer_group_id'] = system_setting('base.default_customer_group_id', 0); // default_customer_group_id为默认客户组名称
        $data['from']              = $data['from'] ?? 'pc';
        $data['locale']            = locale();

        if ($data['email'] ?? '') {
            $data['name'] = substr($data['email'], 0, strrpos($data['email'], '@'));
        }
        $data['avatar']      = $data['avatar'] ?? '';
        $data['active']      = 1;
        $data['ip']          = $data['ip']         ?? '';
        $data['user_agent']  = $data['user_agent'] ?? '';

        if ($customerApproved) {
            $data['status'] = 'pending';
        } else {
            $data['status'] = 'approved';
        }

        hook_action('service.account.register.before', $data);

        $customer = CustomerRepo::create($data);
        $customer->notifyRegistration();

        hook_action('service.account.register.after', $customer);

        return $customer;
    }

    /**
     * 发送验证码通过$type方式，type为email或telephone
     * @param $email
     * @param $type
     * @return void
     */
    public static function sendVerifyCodeForForgotten($email, $type)
    {
        $customer = Customer::query()->where('email', $email)->firstOrFail();
        $code     = PasswordResetService::issueCode($customer, Customer::AUTH_GUARD);
        $customer->notifyVerifyCodeForForgotten($code);
    }

    /**
     * 验证验证码是否正确，并修改密码为新密码
     * @param        $code
     * @param        $account
     * @param        $password
     * @param string $type     $account类型，email代表$account为邮箱地址，telephone代表$account为手机号码
     * @return void
     * @throws \Exception
     */
    public static function verifyAndChangePassword($code, $account, $password, string $type = 'email')
    {
        if ($type === 'telephone') {
            throw new \Exception('暂不支持手机号码找回密码');
        }
        if ($type !== 'email') {
            throw new \Exception('找回密码类型错误');
        }

        $customer = CustomerRepo::findByEmail($account);
        if (! $customer) {
            throw ValidationException::withMessages(['code' => trans('shop/account.verify_code_expired')]);
        }

        PasswordResetService::reset(
            $customer,
            Customer::AUTH_GUARD,
            $code,
            'shop/account',
            function (Customer $customer) use ($password) {
                CustomerRepo::update($customer, ['password' => $password]);
                $customer->update(['last_password_changed_at' => now()]);
            },
        );
    }
}
