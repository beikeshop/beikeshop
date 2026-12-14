<?php

namespace Beike\Ai\Support;

use Closure;
use Exception;
use InvalidArgumentException;

/**
 * 重试策略
 * 支持指数退避、抖动、最大重试次数等配置
 */
class RetryPolicy
{
    /**
     * 最大重试次数
     */
    public int $maxAttempts;

    /**
     * 基础延迟（毫秒）
     */
    public int $baseDelayMs;

    /**
     * 退避乘数
     */
    protected float $backoffMultiplier;

    /**
     * 最大延迟（毫秒）
     */
    protected int $maxDelayMs;

    /**
     * 抖动因子（0-1）
     */
    protected float $jitterFactor;

    /**
     * 可重试的异常类型
     */
    protected array $retryableExceptions;

    /**
     * 重试回调
     */
    protected ?Closure $onRetry = null;

    /**
     * @param int   $maxAttempts       最大重试次数（包括首次尝试）
     * @param int   $baseDelayMs       基础延迟（毫秒）
     * @param float $backoffMultiplier 退避乘数
     * @param int   $maxDelayMs        最大延迟（毫秒）
     * @param float $jitterFactor      抖动因子（0-1）
     */
    public function __construct(
        int $maxAttempts = 3,
        int $baseDelayMs = 100,
        float $backoffMultiplier = 2.0,
        int $maxDelayMs = 30000,
        float $jitterFactor = 0.1
    ) {
        if ($maxAttempts < 1) {
            throw new InvalidArgumentException('maxAttempts must be at least 1');
        }

        if ($jitterFactor < 0 || $jitterFactor > 1) {
            throw new InvalidArgumentException('jitterFactor must be between 0 and 1');
        }

        $this->maxAttempts         = $maxAttempts;
        $this->baseDelayMs         = $baseDelayMs;
        $this->backoffMultiplier   = $backoffMultiplier;
        $this->maxDelayMs          = $maxDelayMs;
        $this->jitterFactor        = $jitterFactor;
        $this->retryableExceptions = [
            \RuntimeException::class,
            \GuzzleHttp\Exception\ConnectException::class,
            \GuzzleHttp\Exception\TransferException::class,
        ];
    }

    /**
     * 设置可重试的异常类型
     */
    public function retryOn(array $exceptions): self
    {
        $this->retryableExceptions = $exceptions;

        return $this;
    }

    /**
     * 设置重试回调
     */
    public function onRetry(Closure $callback): self
    {
        $this->onRetry = $callback;

        return $this;
    }

    /**
     * 执行操作，支持重试
     */
    public function execute(Closure $operation): mixed
    {
        $lastException = null;
        $attempts      = 0;

        while ($attempts < $this->maxAttempts) {
            $attempts++;

            try {
                return $operation();
            } catch (Exception $e) {
                $lastException = $e;

                // 检查是否可重试
                if (! $this->isRetryable($e)) {
                    throw $e;
                }

                // 检查是否还有重试机会
                if ($attempts >= $this->maxAttempts) {
                    break;
                }

                // 计算延迟
                $delay = $this->calculateDelay($attempts);

                // 调用重试回调
                if ($this->onRetry) {
                    ($this->onRetry)($attempts, $e, $delay);
                }

                // 等待
                usleep($delay * 1000);
            }
        }

        throw $lastException;
    }

    /**
     * 执行操作，失败返回 null
     */
    public function executeOrNull(Closure $operation): mixed
    {
        try {
            return $this->execute($operation);
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * 执行操作，失败返回默认值
     */
    public function executeOrDefault(Closure $operation, mixed $default): mixed
    {
        try {
            return $this->execute($operation);
        } catch (Exception $e) {
            return $default;
        }
    }

    /**
     * 检查异常是否可重试
     */
    protected function isRetryable(Exception $e): bool
    {
        foreach ($this->retryableExceptions as $retryableException) {
            if ($e instanceof $retryableException) {
                return true;
            }
        }

        return false;
    }

    /**
     * 计算延迟时间（毫秒）
     * 使用指数退避 + 抖动
     */
    protected function calculateDelay(int $attempt): int
    {
        // 指数退避
        $delay = $this->baseDelayMs * pow($this->backoffMultiplier, $attempt - 1);

        // 限制最大延迟
        $delay = min($delay, $this->maxDelayMs);

        // 添加抖动
        if ($this->jitterFactor > 0) {
            $jitter = $delay * $this->jitterFactor * (mt_rand(0, 1000) / 1000 - 0.5) * 2;
            $delay += $jitter;
        }

        return (int) max(0, $delay);
    }

    /**
     * 创建快速重试策略（短延迟，少重试）
     */
    public static function quick(): self
    {
        return new self(
            maxAttempts: 2,
            baseDelayMs: 50,
            backoffMultiplier: 1.5,
            maxDelayMs: 500
        );
    }

    /**
     * 创建标准重试策略
     */
    public static function standard(): self
    {
        return new self(
            maxAttempts: 3,
            baseDelayMs: 100,
            backoffMultiplier: 2.0,
            maxDelayMs: 5000
        );
    }

    /**
     * 创建激进重试策略（多重试，长延迟）
     */
    public static function aggressive(): self
    {
        return new self(
            maxAttempts: 5,
            baseDelayMs: 200,
            backoffMultiplier: 2.0,
            maxDelayMs: 30000
        );
    }

    /**
     * 创建永不重试策略
     */
    public static function none(): self
    {
        return new self(maxAttempts: 1);
    }
}
