<?php

namespace Beike\Services;

use Beike\Models\AuthUser;
use Beike\Repositories\VerifyCodeRepo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    private const MAX_ATTEMPTS = 5;

    private const LIFETIME_MINUTES = 10;

    public static function issueCode(AuthUser $user, string $purpose): string
    {
        return DB::transaction(function () use ($user, $purpose) {
            $user    = $user->newQuery()->lockForUpdate()->findOrFail($user->getKey());
            $account = self::accountKey($user, $purpose);
            $code    = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            VerifyCodeRepo::deleteByAccount($account);
            VerifyCodeRepo::create(['account' => $account, 'code' => $code]);

            return $code;
        });
    }

    public static function reset(AuthUser $user, string $purpose, string $code, string $translations, callable $updatePassword): void
    {
        $error = DB::transaction(function () use ($user, $purpose, $code, $updatePassword) {
            $user       = $user->newQuery()->lockForUpdate()->findOrFail($user->getKey());
            $verifyCode = VerifyCodeRepo::findByAccount(self::accountKey($user, $purpose));

            if ($verifyCode === null) {
                return 'verify_code_expired';
            }

            $attemptKey = 'password-reset-code:' . $verifyCode->getKey();
            if ($verifyCode->created_at->addMinutes(self::LIFETIME_MINUTES)->lte(now())
                || RateLimiter::tooManyAttempts($attemptKey, self::MAX_ATTEMPTS)) {
                $verifyCode->delete();

                return 'verify_code_expired';
            }

            if (! hash_equals((string) $verifyCode->code, $code)) {
                if (RateLimiter::hit($attemptKey, self::LIFETIME_MINUTES * 60) >= self::MAX_ATTEMPTS) {
                    $verifyCode->delete();

                    return 'verify_code_expired';
                }

                return 'verify_code_error';
            }

            $updatePassword($user);
            $verifyCode->delete();

            return null;
        });

        if ($error !== null) {
            throw ValidationException::withMessages(['code' => trans($translations . '.' . $error)]);
        }
    }

    private static function accountKey(AuthUser $user, string $purpose): string
    {
        return 'password-reset:' . $purpose . ':' . hash('sha256', $user->email);
    }
}
