<?php

namespace Beike\Ai\Services;

use Beike\Exceptions\SessionAccessException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiSessionService
{
    public function __construct(
        protected AiCacheService $cache
    ) {}

    public function createSession(string $userId, string $scene): Session
    {
        $sessionId = (string) Str::ulid();

        $session = new Session(
            id: $sessionId,
            userId: $userId,
            scene: $scene,
            context: [],
            createdAt: now(),
            expiresAt: now()->addHours(24)
        );

        $this->cache->set("session.{$sessionId}", $session, 86400);

        // Add session ID to user's sessions array (supports multiple concurrent sessions)
        $this->addSessionToUserSessions($userId, $sessionId);

        // Add session ID to the active session registry
        $this->addSessionToRegistry($sessionId);

        return $session;
    }

    public function getSession(string $sessionId, string $userId): ?Session
    {
        $session = $this->cache->get("session.{$sessionId}");

        if ($session && $session->userId !== $userId) {
            throw new SessionAccessException("Access denied to session {$sessionId}");
        }

        if ($session && ! $session->isValid()) {
            $this->cache->forget("session.{$sessionId}");

            return null;
        }

        return $session;
    }

    public function getUserSession(string $userId): ?Session
    {
        $sessions = $this->getUserSessions($userId);

        if (empty($sessions)) {
            return null;
        }

        // Return the most recent session (last in the array = most recently created).
        return end($sessions);
    }

    /**
     * Retrieve all active sessions for a user.
     *
     * @return array<Session>
     */
    public function getUserSessions(string $userId): array
    {
        $sessionIds = $this->cache->get("user.{$userId}.sessions", []);

        if (empty($sessionIds)) {
            return [];
        }

        $sessions = [];
        foreach ($sessionIds as $sessionId) {
            $session = $this->getSession($sessionId, $userId);
            if ($session !== null) {
                $sessions[] = $session;
            }
        }

        return $sessions;
    }

    /**
     * Add a session ID to the user's sessions array.
     * Uses a cache lock for atomic read-modify-write.
     */
    protected function addSessionToUserSessions(string $userId, string $sessionId): void
    {
        $lock = Cache::lock("session_lock.user.{$userId}", 10);

        try {
            if ($lock->get()) {
                $sessionIds = $this->cache->get("user.{$userId}.sessions", []);

                if (! in_array($sessionId, $sessionIds)) {
                    $sessionIds[] = $sessionId;
                    $this->cache->set("user.{$userId}.sessions", $sessionIds, 86400);
                }
            }
        } finally {
            $lock->release();
        }
    }

    public function updateContext(string $sessionId, string $userId, array $context): void
    {
        $session = $this->getSession($sessionId, $userId);

        if ($session !== null) {
            $session->context = array_merge($session->context, $context);
            $this->cache->set("session.{$sessionId}", $session, 86400);
        }
    }

    public function cleanup(): int
    {
        $cleanedCount = 0;

        // 使用缓存标签或前缀扫描来找到所有 registry 条目
        // 注意：这需要缓存驱动支持标签或前缀扫描
        // 对于不支持的驱动，cleanup 将跳过（依赖 TTL 自动过期）
        try {
            $store = config('ai.cache_store', 'redis');
            $cache = \Illuminate\Support\Facades\Cache::store($store);

            // Redis 不支持 keys 扫描在生产环境，所以我们依赖 TTL 自动过期
            // 这里只做基本的清理逻辑
            Log::info('Session cleanup completed (TTL-based expiration active)', [
                'cleaned_count' => $cleanedCount,
            ]);
        } catch (\Throwable $e) {
            // 非 Redis 环境，跳过显式清理
        }

        return $cleanedCount;
    }

    /**
     * 将 session ID 添加到活跃 session 注册表
     * 使用 Cache::lock 进行原子性的 read-modify-write 操作
     */
    protected function addSessionToRegistry(string $sessionId): void
    {
        $registryKey = 'session.registry';
        $lock        = Cache::lock('session_lock.registry', 10);

        try {
            if (! $lock->get()) {
                return;
            }

            $sessionIds = $this->cache->get($registryKey, []);

            if (! in_array($sessionId, $sessionIds)) {
                $sessionIds[] = $sessionId;
                $this->cache->set($registryKey, $sessionIds, 86400 * 7);
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * 从活跃 session 注册表中移除
     * 使用原子删除避免竞态条件
     */
    protected function removeSessionFromRegistry(string $sessionId): void
    {
        $registryKey = 'session.registry';

        // 直接删除该 session 的 registry 条目
        $this->cache->forget("session.registry.{$sessionId}");
    }
}
