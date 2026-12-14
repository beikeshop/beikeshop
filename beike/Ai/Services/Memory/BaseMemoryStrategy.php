<?php

namespace Beike\Ai\Services\Memory;

/**
 * 记忆策略基类
 */
abstract class BaseMemoryStrategy
{
    protected ?string $sessionId = null;

    public function setSessionId(?string $sessionId): void
    {
        $this->sessionId = $sessionId;
    }

    abstract public function store(string $key, mixed $value, array $context = []): void;

    abstract public function retrieve(string $query, int $limit = 10): array;

    abstract public function summarize(array $memories): string;

    abstract public function forget(string $key): void;

    abstract public function clear(?string $sessionId = null): void;

    abstract public function getName(): string;
}
