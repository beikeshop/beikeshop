<?php

namespace Beike\Ai\Services;

use Beike\Ai\Models\AiUserSetting;
use Beike\Ai\Repositories\AiUserSettingRepo;

/**
 * AI 用户设置服务
 */
class AiUserSettingService
{
    /**
     * 获取用户的所有设置
     */
    public function getUserSettings(int $userId, string $userType = 'admin'): array
    {
        return AiUserSettingRepo::getUserSettings($userId, $userType);
    }

    /**
     * 获取用户的单个设置项
     */
    public function getUserSetting(int $userId, string $userType, string $key, mixed $default = null): mixed
    {
        return AiUserSettingRepo::getUserSetting($userId, $userType, $key, $default);
    }

    /**
     * 设置用户的设置项
     */
    public function setUserSetting(int $userId, string $userType, string $key, mixed $value): AiUserSetting
    {
        return AiUserSetting::updateOrCreate(
            [
                'user_id'   => $userId,
                'user_type' => $userType,
                'key'       => $key,
            ],
            [
                'value' => $value,
            ]
        );
    }

    /**
     * 批量设置用户的设置项
     */
    public function setUserSettings(int $userId, string $userType, array $settings): void
    {
        foreach ($settings as $key => $value) {
            $this->setUserSetting($userId, $userType, $key, $value);
        }
    }

    /**
     * 删除用户的设置项
     */
    public function deleteUserSetting(int $userId, string $userType, string $key): bool
    {
        return AiUserSetting::where('user_id', $userId)
            ->where('user_type', $userType)
            ->where('key', $key)
            ->delete() > 0;
    }
}
