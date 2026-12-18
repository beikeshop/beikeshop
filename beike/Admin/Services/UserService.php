<?php

/**
 * UserService.php
 *
 * @copyright  2022 beikeshop.com - All Rights Reserved
 * @link       https://beikeshop.com
 * @author     guangda <service@guangda.work>
 * @created    2022-07-14 12:12:57
 * @modified   2022-07-14 12:12:57
 */

namespace Beike\Admin\Services;

use Beike\Models\AdminUser;
use Beike\Repositories\AdminUserTokenRepo;
use Beike\Repositories\UserRepo;
use Beike\Services\PasswordResetService;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * 发送验证码通过$type方式，type为email或telephone
     * @param $email
     * @return void
     */
    public static function sendVerifyCodeForForgotten($email)
    {
        $user = UserRepo::findByEmail($email);
        $code = PasswordResetService::issueCode($user, AdminUser::AUTH_GUARD);
        $user->notifyVerifyCodeForForgotten($code);
    }

    /**
     * 验证验证码是否正确，并修改密码为新密码
     * @param $code
     * @param $account
     * @param $password
     * @return void
     */
    public static function verifyAndChangePassword($code, $account, $password)
    {
        $user = UserRepo::findByEmail($account);
        if (! $user) {
            throw ValidationException::withMessages(['code' => trans('admin/user.verify_code_expired')]);
        }

        PasswordResetService::reset(
            $user,
            AdminUser::AUTH_GUARD,
            $code,
            'admin/user',
            function (AdminUser $user) use ($password) {
                UserRepo::update($user, ['password' => $password]);
                AdminUserTokenRepo::updateTokensByUser($user, []);
            },
        );
    }
}
