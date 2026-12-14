<?php

namespace Beike\Ai\Repositories;

use Beike\Ai\Models\AiUserSetting;
use Illuminate\Database\Eloquent\Builder;

/**
 * AI 用户设置数据仓库
 */
class AiUserSettingRepo
{
    /**
     * 获取用户的所有设置
     */
    public static function getUserSettings(int $userId, string $userType = 'admin'): array
    {
        return AiUserSetting::where('user_id', $userId)
            ->where('user_type', $userType)
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->key => $item->value];
            })
            ->toArray();
    }

    /**
     * 获取用户的单个设置项
     */
    public static function getUserSetting(int $userId, string $userType, string $key, mixed $default = null): mixed
    {
        $setting = AiUserSetting::where('user_id', $userId)
            ->where('user_type', $userType)
            ->where('key', $key)
            ->first();

        return $setting?->value ?? $default;
    }

    /**
     * 根据 ID 查找设置
     */
    public static function findById(int $id): ?AiUserSetting
    {
        return AiUserSetting::find($id);
    }

    /**
     * 获取查询构建器
     */
    public static function getBuilder(array $filters = []): Builder
    {
        $builder = AiUserSetting::query()->orderBy('created_at', 'desc');

        if (isset($filters['user_id'])) {
            $builder->where('user_id', $filters['user_id']);
        }

        if (isset($filters['user_type'])) {
            $builder->where('user_type', $filters['user_type']);
        }

        if (isset($filters['key'])) {
            $builder->where('key', $filters['key']);
        }

        return hook_filter('repo.ai_user_setting.builder', $builder);
    }
}
