<?php

namespace Beike\Ai\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AI 用户设置模型
 */
class AiUserSetting extends Model
{
    protected $table = 'ai_user_settings';

    protected $fillable = [
        'user_id',
        'user_type',
        'key',
        'value',
    ];

    protected $casts = [
        'value' => 'array',
    ];

    /**
     * 根据用户 ID 查询
     */
    public function scopeByUser($query, int $userId, string $userType = 'admin')
    {
        return $query->where('user_id', $userId)->where('user_type', $userType);
    }

    /**
     * 根据键查询
     */
    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }

    /**
     * 获取用户的所有设置
     */
    public static function getUserSettings(int $userId, string $userType = 'admin'): array
    {
        return self::byUser($userId, $userType)
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->key => $item->value];
            })
            ->toArray();
    }

    /**
     * 设置用户的设置项
     */
    public static function setUserSetting(int $userId, string $userType, string $key, mixed $value): self
    {
        return self::updateOrCreate(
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
}
