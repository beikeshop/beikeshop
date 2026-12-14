<?php

namespace Beike\Ai\Services\Memory;

use InvalidArgumentException;

/**
 * 记忆管理器
 * 管理多种记忆策略
 */
class MemoryManager
{
    /**
     * 已注册的策略
     */
    protected array $strategies = [];

    /**
     * 默认策略名称
     */
    protected string $defaultStrategy = 'conversation';

    /**
     * 当前会话 ID
     */
    protected string $sessionId;

    public function __construct(string $sessionId)
    {
        $this->sessionId = $sessionId;
    }

    /**
     * 注册记忆策略
     */
    public function registerStrategy(string $name, BaseMemoryStrategy $strategy): self
    {
        if (method_exists($strategy, 'setSessionId')) {
            $strategy->setSessionId($this->sessionId);
        }

        $this->strategies[$name] = $strategy;

        return $this;
    }

    /**
     * 设置默认策略
     */
    public function setDefaultStrategy(string $name): self
    {
        if (! isset($this->strategies[$name])) {
            throw new InvalidArgumentException("Strategy '{$name}' is not registered");
        }

        $this->defaultStrategy = $name;

        return $this;
    }

    /**
     * 获取策略
     */
    public function getStrategy(string $name): BaseMemoryStrategy
    {
        if (! isset($this->strategies[$name])) {
            throw new InvalidArgumentException("Strategy '{$name}' is not registered");
        }

        return $this->strategies[$name];
    }

    /**
     * 存储记忆
     */
    public function store(string $key, mixed $value, array $context = [], ?string $strategy = null): void
    {
        $strategyName     = $strategy ?? $this->defaultStrategy;
        $strategyInstance = $this->getStrategy($strategyName);

        $context['session_id'] = $this->sessionId;
        $strategyInstance->store($key, $value, $context);
    }

    /**
     * 检索记忆
     */
    public function retrieve(string $query, int $limit = 10, ?string $strategy = null): array
    {
        $strategyName     = $strategy ?? $this->defaultStrategy;
        $strategyInstance = $this->getStrategy($strategyName);

        return $strategyInstance->retrieve($query, $limit);
    }

    /**
     * 生成摘要
     */
    public function summarize(array $memories, ?string $strategy = null): string
    {
        $strategyName     = $strategy ?? $this->defaultStrategy;
        $strategyInstance = $this->getStrategy($strategyName);

        return $strategyInstance->summarize($memories);
    }

    /**
     * 删除记忆
     */
    public function forget(string $key, ?string $strategy = null): void
    {
        $strategyName     = $strategy ?? $this->defaultStrategy;
        $strategyInstance = $this->getStrategy($strategyName);

        $strategyInstance->forget($key);
    }

    /**
     * 清空所有记忆
     */
    public function clear(?string $strategy = null): void
    {
        $strategyName     = $strategy ?? $this->defaultStrategy;
        $strategyInstance = $this->getStrategy($strategyName);

        $strategyInstance->clear($this->sessionId);
    }

    /**
     * 获取会话 ID
     */
    public function getSessionId(): string
    {
        return $this->sessionId;
    }

    /**
     * 设置会话 ID（用于按对话隔离记忆）
     */
    public function setSessionId(string $sessionId): self
    {
        $this->sessionId = $sessionId;

        foreach ($this->strategies as $strategy) {
            if (method_exists($strategy, 'setSessionId')) {
                $strategy->setSessionId($sessionId);
            }
        }

        return $this;
    }

    /**
     * 获取所有已注册的策略名称
     */
    public function getAvailableStrategies(): array
    {
        return array_keys($this->strategies);
    }
}
