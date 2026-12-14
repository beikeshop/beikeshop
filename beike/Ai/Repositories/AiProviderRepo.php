<?php

namespace Beike\Ai\Repositories;

use Beike\Models\AiProvider;
use Illuminate\Database\Eloquent\Builder;

/**
 * AI 提供商数据仓库
 */
class AiProviderRepo
{
    /**
     * 获取所有提供商列表
     */
    public static function list(array $filters = [])
    {
        return static::getBuilder($filters)->paginate($filters['per_page'] ?? 20);
    }

    /**
     * 获取所有启用的提供商
     */
    public static function getEnabled(): Builder
    {
        return AiProvider::query()
            ->where('enabled', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * 根据 key 查找提供商
     */
    public static function findByKey(string $key): ?AiProvider
    {
        return AiProvider::where('key', $key)->first();
    }

    /**
     * 根据 ID 查找提供商
     */
    public static function findById(int $id): ?AiProvider
    {
        return AiProvider::find($id);
    }

    /**
     * 获取查询构建器
     */
    public static function getBuilder(array $filters = []): Builder
    {
        $builder = AiProvider::query()->orderBy('sort_order')->orderBy('id');

        if (isset($filters['enabled'])) {
            $builder->where('enabled', (bool) $filters['enabled']);
        }

        if (isset($filters['driver'])) {
            $builder->where('driver', $filters['driver']);
        }

        if (isset($filters['keyword'])) {
            $builder->where(function ($query) use ($filters) {
                $query->where('key', 'like', "%{$filters['keyword']}%")
                    ->orWhere('name', 'like', "%{$filters['keyword']}%");
            });
        }

        return hook_filter('repo.ai_provider.builder', $builder);
    }
}
