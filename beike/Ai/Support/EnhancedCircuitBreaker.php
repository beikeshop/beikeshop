<?php

namespace Beike\Ai\Support;

use App\Events\Ai\CircuitTripped;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

/**
 * 增强版断路器
 * 支持滑动窗口故障统计、慢调用检测、手动控制
 */
class EnhancedCircuitBreaker
{
    /**
     * 断路器状态
     */
    public const STATE_CLOSED = 'closed';

    public const STATE_OPEN = 'open';

    public const STATE_HALF_OPEN = 'half-open';

    /**
     * 配置
     */
    protected array $config = [
        'failure_threshold'        => 5,        // 故障阈值
        'success_threshold'        => 3,        // 成功阈值（半开状态）
        'recovery_timeout'         => 60,        // 恢复超时（秒）
        'window_size'              => 60,             // 滑动窗口大小（秒）
        'slow_call_threshold'      => 5.0,    // 慢调用阈值（秒）
        'slow_call_rate_threshold' => 0.5, // 慢调用率阈值
        'min_calls_for_stats'      => 10,     // 最小调用次数（用于统计）
    ];

    /**
     * 手动控制状态
     */
    protected array $manualStates = [];

    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * 执行操作
     */
    public function execute(Closure $operation, string $provider, ?Closure $fallback = null): mixed
    {
        // 检查手动控制
        if ($this->isManuallyForcedOpen($provider)) {
            return $this->handleFallback($provider, $fallback);
        }

        $state = $this->getState($provider);

        if ($state === self::STATE_OPEN) {
            return $this->handleFallback($provider, $fallback);
        }

        $startTime = microtime(true);

        try {
            $result   = $operation();
            $duration = microtime(true) - $startTime;

            $this->recordSuccess($provider, $duration);

            return $result;
        } catch (\Throwable $e) {
            $duration = microtime(true) - $startTime;

            $this->recordFailure($provider, $duration);

            if ($this->shouldTripCircuit($provider)) {
                $this->tripCircuit($provider);
            }

            throw $e;
        }
    }

    /**
     * 获取断路器状态
     */
    public function getState(string $provider): string
    {
        // 检查手动控制
        if (isset($this->manualStates[$provider])) {
            return $this->manualStates[$provider];
        }

        $state = $this->cache()->get($this->key($provider, 'state'), self::STATE_CLOSED);

        if ($state === self::STATE_OPEN) {
            $lastFailure = $this->cache()->get($this->key($provider, 'last_failure'), 0);
            if (time() - $lastFailure >= $this->config['recovery_timeout']) {
                return self::STATE_HALF_OPEN;
            }
        }

        return $state;
    }

    /**
     * 记录成功
     */
    protected function recordSuccess(string $provider, float $duration): void
    {
        $state = $this->getState($provider);

        // 记录到滑动窗口
        $this->recordToWindow($provider, true, $duration);

        if ($state === self::STATE_HALF_OPEN) {
            $key = $this->key($provider, 'success_count');
            $this->cache()->increment($key);
            $count = $this->cache()->get($key, 0);

            if ($count >= $this->config['success_threshold']) {
                $this->resetCircuit($provider);
            }
        }
    }

    /**
     * 记录失败
     */
    protected function recordFailure(string $provider, float $duration): void
    {
        // 记录到滑动窗口
        $this->recordToWindow($provider, false, $duration);

        $this->cache()->put($this->key($provider, 'last_failure'), time(), $this->getCacheTtl());
    }

    /**
     * 记录到滑动窗口
     */
    protected function recordToWindow(string $provider, bool $success, float $duration): void
    {
        $windowKey = $this->key($provider, 'window');
        $window    = $this->cache()->get($windowKey, []);

        $now      = time();
        $window[] = [
            'timestamp' => $now,
            'success'   => $success,
            'duration'  => $duration,
        ];

        // 清理过期记录
        $windowSize = $this->config['window_size'];
        $window     = array_filter($window, fn ($record) => $now - $record['timestamp'] < $windowSize);
        $window     = array_values($window);

        $this->cache()->put($windowKey, $window, $windowSize);
    }

    /**
     * 判断是否应该触发断路器
     */
    protected function shouldTripCircuit(string $provider): bool
    {
        $window = $this->getWindow($provider);

        if (count($window) < $this->config['min_calls_for_stats']) {
            // 调用次数不足，使用简单计数
            $failureCount = $this->cache()->get($this->key($provider, 'failure_count'), 0);

            return $failureCount >= $this->config['failure_threshold'];
        }

        // 计算故障率
        $failures    = array_filter($window, fn ($r) => ! $r['success']);
        $failureRate = count($failures) / count($window);

        // 计算慢调用率
        $slowCalls    = array_filter($window, fn ($r) => $r['duration'] >= $this->config['slow_call_threshold']);
        $slowCallRate = count($slowCalls) / count($window);

        // 故障率或慢调用率超过阈值
        return $failureRate >= 0.5 || $slowCallRate >= $this->config['slow_call_rate_threshold'];
    }

    /**
     * 获取滑动窗口数据
     */
    protected function getWindow(string $provider): array
    {
        return $this->cache()->get($this->key($provider, 'window'), []);
    }

    /**
     * 触发断路器
     */
    protected function tripCircuit(string $provider): void
    {
        $this->cache()->put($this->key($provider, 'state'), self::STATE_OPEN, $this->getCacheTtl());

        Event::dispatch(new CircuitTripped($provider));
    }

    /**
     * 重置断路器
     */
    protected function resetCircuit(string $provider): void
    {
        $this->cache()->forget($this->key($provider, 'state'));
        $this->cache()->forget($this->key($provider, 'failure_count'));
        $this->cache()->forget($this->key($provider, 'success_count'));
        $this->cache()->forget($this->key($provider, 'last_failure'));
        $this->cache()->forget($this->key($provider, 'window'));
    }

    /**
     * 处理回退
     */
    protected function handleFallback(string $provider, ?Closure $fallback): mixed
    {
        if ($fallback) {
            return $fallback();
        }

        return $this->defaultFallback($provider);
    }

    /**
     * 默认回退
     */
    protected function defaultFallback(string $provider): array
    {
        return [
            'error'    => true,
            'message'  => "AI 提供商 {$provider} 暂时不可用，请稍后重试。",
            'fallback' => true,
        ];
    }

    /**
     * 手动打开断路器
     */
    public function forceOpen(string $provider): void
    {
        $this->manualStates[$provider] = self::STATE_OPEN;
        $this->cache()->put($this->key($provider, 'state'), self::STATE_OPEN, $this->getCacheTtl());
    }

    /**
     * 手动关闭断路器
     */
    public function forceClose(string $provider): void
    {
        unset($this->manualStates[$provider]);
        $this->resetCircuit($provider);
    }

    /**
     * 检查是否手动强制打开
     */
    protected function isManuallyForcedOpen(string $provider): bool
    {
        return isset($this->manualStates[$provider]) && $this->manualStates[$provider] === self::STATE_OPEN;
    }

    /**
     * 获取断路器统计信息
     */
    public function getStats(string $provider): array
    {
        $window    = $this->getWindow($provider);
        $failures  = array_filter($window, fn ($r) => ! $r['success']);
        $slowCalls = array_filter($window, fn ($r) => $r['duration'] >= $this->config['slow_call_threshold']);

        return [
            'provider'       => $provider,
            'state'          => $this->getState($provider),
            'total_calls'    => count($window),
            'failures'       => count($failures),
            'failure_rate'   => count($window) > 0 ? count($failures) / count($window) : 0,
            'slow_calls'     => count($slowCalls),
            'slow_call_rate' => count($window) > 0 ? count($slowCalls)                            / count($window) : 0,
            'avg_duration'   => count($window) > 0 ? array_sum(array_column($window, 'duration')) / count($window) : 0,
        ];
    }

    /**
     * 生成缓存键
     */
    protected function key(string $provider, string $type): string
    {
        return "ai.circuit.{$provider}.{$type}";
    }

    /**
     * 获取缓存 TTL
     */
    protected function getCacheTtl(): int
    {
        return $this->config['recovery_timeout'] * 2;
    }

    /**
     * 获取缓存实例
     */
    protected function cache()
    {
        return Cache::store(config('ai.cache_store', 'redis'));
    }
}
