<?php

namespace Beike\Ai\Repositories;

use Beike\Ai\Models\AiPrompt;
use Illuminate\Database\Eloquent\Builder;

/**
 * AI 提示词数据仓库
 */
class AiPromptRepo
{
    /**
     * 获取提示词列表
     */
    public static function list(array $filters = [])
    {
        return static::getBuilder($filters)->paginate($filters['per_page'] ?? 20);
    }

    /**
     * 根据名称获取活跃版本的提示词
     */
    public static function findActiveByName(string $name): ?AiPrompt
    {
        return AiPrompt::where('name', $name)
            ->where('is_active', true)
            ->first();
    }

    /**
     * 根据名称和版本获取提示词
     */
    public static function findByNameAndVersion(string $name, string $version): ?AiPrompt
    {
        return AiPrompt::where('name', $name)
            ->where('version', $version)
            ->first();
    }

    /**
     * 根据 ID 查找提示词
     */
    public static function findById(int $id): ?AiPrompt
    {
        return AiPrompt::find($id);
    }

    /**
     * 获取所有活跃的提示词
     */
    public static function getActive(): Builder
    {
        return AiPrompt::where('is_active', true)->orderBy('name');
    }

    /**
     * 获取查询构建器
     */
    public static function getBuilder(array $filters = []): Builder
    {
        $builder = AiPrompt::query()->orderBy('name')->orderBy('version', 'desc');

        if (isset($filters['name'])) {
            $builder->where('name', $filters['name']);
        }

        if (isset($filters['version'])) {
            $builder->where('version', $filters['version']);
        }

        if (isset($filters['is_active'])) {
            $builder->where('is_active', (bool) $filters['is_active']);
        }

        if (isset($filters['keyword'])) {
            $builder->where(function ($query) use ($filters) {
                $query->where('name', 'like', "%{$filters['keyword']}%")
                    ->orWhere('content', 'like', "%{$filters['keyword']}%");
            });
        }

        return hook_filter('repo.ai_prompt.builder', $builder);
    }
}
