<?php

namespace Beike\Ai\Services\Memory;

use Illuminate\Support\Facades\Cache;

/**
 * 对话记忆策略
 * 基于缓存的简单对话记忆
 */
class ConversationMemory extends BaseMemoryStrategy
{
    /**
     * 最大消息数量
     */
    protected int $maxMessages;

    /**
     * 缓存前缀
     */
    protected string $cachePrefix;

    /**
     * 缓存 TTL（秒）
     */
    protected int $cacheTtl;

    protected string $cacheStore;

    protected ?string $sessionId = null;

    public function __construct(
        int $maxMessages = 50,
        string $cachePrefix = 'ai_memory_conversation_',
        int $cacheTtl = 86400,
        ?string $cacheStore = null
    ) {
        $this->maxMessages = $maxMessages;
        $this->cachePrefix = $cachePrefix;
        $this->cacheTtl    = $cacheTtl;
        $this->cacheStore  = $cacheStore ?? config('ai.cache_store', 'redis');
    }

    public function setSessionId(?string $sessionId): void
    {
        $this->sessionId = $sessionId;
    }

    /**
     * 存储记忆
     */
    public function store(string $key, mixed $value, array $context = []): void
    {
        $sessionId       = $context['session_id'] ?? $this->sessionId ?? 'default';
        $this->sessionId = $sessionId;
        $cacheKey        = $this->getCacheKey($sessionId);

        $messages = $this->cache()->get($cacheKey, []);

        $messages[] = [
            'key'       => $key,
            'value'     => $value,
            'timestamp' => time(),
            'context'   => $context,
        ];

        // 限制消息数量
        if (count($messages) > $this->maxMessages) {
            $messages = array_slice($messages, -$this->maxMessages);
        }

        $this->cache()->put($cacheKey, $messages, $this->cacheTtl);
    }

    /**
     * 检索相关记忆
     */
    public function retrieve(string $query, int $limit = 10): array
    {
        $sessionId = $this->sessionId ?? $this->extractSessionId($query);
        $cacheKey  = $this->getCacheKey($sessionId);

        $messages = $this->cache()->get($cacheKey, []);

        // 返回最近的 N 条记忆
        return array_slice($messages, -$limit);
    }

    /**
     * 生成记忆摘要
     */
    public function summarize(array $memories): string
    {
        if (empty($memories)) {
            return '';
        }

        $summary = "对话历史摘要:\n";
        foreach ($memories as $memory) {
            $value = is_array($memory['value']) ? json_encode($memory['value']) : $memory['value'];
            $summary .= "- {$memory['key']}: {$value}\n";
        }

        return $summary;
    }

    /**
     * 删除记忆
     */
    public function forget(string $key): void
    {
        $sessionId = $this->sessionId;
        if (! $sessionId) {
            return;
        }

        $cacheKey = $this->getCacheKey($sessionId);
        $messages = $this->cache()->get($cacheKey, []);

        $messages = array_values(array_filter($messages, function ($memory) use ($key) {
            return ($memory['key'] ?? null) !== $key;
        }));

        $this->cache()->put($cacheKey, $messages, $this->cacheTtl);
    }

    /**
     * 清空所有记忆
     */
    public function clear(?string $sessionId = null): void
    {
        $targetSessionId = $sessionId ?? $this->sessionId;
        if (! $targetSessionId) {
            return;
        }

        $this->cache()->forget($this->getCacheKey($targetSessionId));
    }

    /**
     * 获取策略名称
     */
    public function getName(): string
    {
        return 'conversation';
    }

    /**
     * 获取缓存键
     */
    protected function getCacheKey(string $sessionId): string
    {
        return $this->cachePrefix . $sessionId;
    }

    protected function cache()
    {
        return Cache::store($this->cacheStore);
    }

    /**
     * 从查询中提取会话 ID
     */
    protected function extractSessionId(string $query): string
    {
        return 'default';
    }
}
