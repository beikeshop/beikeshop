<?php

namespace Beike\Ai\Services\Quota;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * 资源配额管理器
 */
class QuotaManager
{
    /**
     * 配额类型
     */
    public const TYPE_TOKEN = 'token';

    public const TYPE_REQUEST = 'request';

    public const TYPE_CONCURRENT = 'concurrent';

    /**
     * 缓存前缀
     */
    protected string $cachePrefix = 'ai_quota_';

    /**
     * 配额配置
     */
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'default_token_limit'      => 100000,
            'default_request_limit'    => 1000,
            'default_concurrent_limit' => 10,
        ], $config);
    }

    /**
     * 检查配额
     */
    public function checkQuota(int $userId, string $type, string $resource = 'default'): bool
    {
        // Root users bypass quota
        $user = \Beike\Models\AdminUser::find($userId);
        if ($user && $user->is_root) {
            return true;
        }

        $usage = $this->getUsage($userId, $type, $resource);
        $limit = $this->getLimit($userId, $type, $resource);

        return $usage < $limit;
    }

    /**
     * 消耗配额（原子操作）
     */
    public function consumeQuota(int $userId, string $type, int $amount = 1, string $resource = 'default'): bool
    {
        $cacheKey = $this->getCacheKey($userId, $type, $resource);
        $lockKey  = "quota_lock.{$cacheKey}";
        $lock     = Cache::lock($lockKey, 10);

        if (! $lock->get()) {
            return false;
        }

        try {
            $limit   = $this->getLimit($userId, $type, $resource);
            $current = Cache::get($cacheKey, 0);

            if ($current + $amount > $limit) {
                return false;
            }

            Cache::put($cacheKey, $current + $amount, 86400);

            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * 获取使用量
     */
    public function getUsage(int $userId, string $type, string $resource = 'default'): int
    {
        $cacheKey = $this->getCacheKey($userId, $type, $resource);

        return Cache::get($cacheKey, 0);
    }

    /**
     * 获取限制
     */
    public function getLimit(int $userId, string $type, string $resource = 'default'): int
    {
        // 从数据库获取用户配额配置
        try {
            $quota = DB::table('ai_user_quotas')
                ->where('user_id', $userId)
                ->where('type', $type)
                ->where('resource', $resource)
                ->first();

            if ($quota) {
                return $quota->limit;
            }
        } catch (\Illuminate\Database\QueryException $e) {
            // Table may not exist yet (migration not run), use defaults
        }

        // 返回默认限制
        return match ($type) {
            self::TYPE_TOKEN      => $this->config['default_token_limit'],
            self::TYPE_REQUEST    => $this->config['default_request_limit'],
            self::TYPE_CONCURRENT => $this->config['default_concurrent_limit'],
            'chat'                => $this->config['default_request_limit'],
            default               => 0,
        };
    }

    /**
     * 设置配额限制
     */
    public function setLimit(int $userId, string $type, int $limit, string $resource = 'default'): void
    {
        DB::table('ai_user_quotas')->updateOrInsert(
            ['user_id' => $userId, 'type' => $type, 'resource' => $resource],
            ['limit' => $limit, 'updated_at' => now()]
        );
    }

    /**
     * 重置配额
     */
    public function resetQuota(int $userId, string $type, string $resource = 'default'): void
    {
        $cacheKey = $this->getCacheKey($userId, $type, $resource);
        Cache::forget($cacheKey);
    }

    /**
     * 获取配额使用百分比
     */
    public function getUsagePercent(int $userId, string $type, string $resource = 'default'): float
    {
        $usage = $this->getUsage($userId, $type, $resource);
        $limit = $this->getLimit($userId, $type, $resource);

        return $limit > 0 ? ($usage / $limit) * 100 : 0;
    }

    /**
     * 检查是否接近限制
     */
    public function isNearLimit(int $userId, string $type, string $resource = 'default', float $threshold = 0.8): bool
    {
        $percent = $this->getUsagePercent($userId, $type, $resource);

        return $percent >= $threshold * 100;
    }

    /**
     * 获取缓存键
     */
    protected function getCacheKey(int $userId, string $type, string $resource): string
    {
        return $this->cachePrefix . "{$userId}_{$type}_{$resource}";
    }
}
