<?php

namespace Beike\Ai\Repositories;

use Beike\Ai\Models\AiMemory;
use Illuminate\Database\Eloquent\Builder;

/**
 * AI 记忆数据仓库
 */
class AiMemoryRepo
{
    /**
     * 根据会话 ID 获取记忆列表
     */
    public static function listBySession(string $sessionId, array $filters = [])
    {
        return static::getBuilder($filters)
            ->where('session_id', $sessionId)
            ->paginate($filters['per_page'] ?? 50);
    }

    /**
     * 根据会话 ID 和键获取记忆
     */
    public static function findBySessionAndKey(string $sessionId, string $key): ?AiMemory
    {
        return AiMemory::where('session_id', $sessionId)
            ->where('key', $key)
            ->first();
    }

    /**
     * 根据会话 ID 获取所有记忆
     */
    public static function getAllBySession(string $sessionId): Builder
    {
        return AiMemory::where('session_id', $sessionId);
    }

    /**
     * 根据 ID 查找记忆
     */
    public static function findById(int $id): ?AiMemory
    {
        return AiMemory::find($id);
    }

    /**
     * 获取查询构建器
     */
    public static function getBuilder(array $filters = []): Builder
    {
        $builder = AiMemory::query()->orderBy('created_at', 'desc');

        if (isset($filters['session_id'])) {
            $builder->where('session_id', $filters['session_id']);
        }

        if (isset($filters['key'])) {
            $builder->where('key', $filters['key']);
        }

        return hook_filter('repo.ai_memory.builder', $builder);
    }
}
