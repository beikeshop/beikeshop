<?php

namespace Beike\Ai\Support;

use App\Events\Ai\CircuitTripped;
use Illuminate\Support\Facades\Cache;

class CircuitBreaker
{
    /**
     * @var array{failure_threshold: int, recovery_timeout: int, success_threshold: int}
     */
    protected array $config = [
        'failure_threshold' => 5,
        'recovery_timeout'  => 60,
        'success_threshold' => 3,
    ];

    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);
    }

    public function execute(callable $operation, string $provider, ?callable $fallback = null): mixed
    {
        $state = $this->getState($provider);

        if ($state === 'open') {
            return $fallback ? $fallback() : $this->defaultFallback($provider);
        }

        try {
            $result = $operation();
            $this->recordSuccess($provider);

            return $result;
        } catch (\Throwable $e) {
            $this->recordFailure($provider);

            if ($this->getFailureCount($provider) >= $this->config['failure_threshold']) {
                $this->tripCircuit($provider);
            }

            throw $e;
        }
    }

    protected function cache()
    {
        return Cache::store(config('ai.cache_store', 'redis'));
    }

    protected function getState(string $provider): string
    {
        $state = $this->cache()->get("ai.circuit.{$provider}.state", 'closed');

        if ($state === 'open') {
            $lastFailure = $this->cache()->get("ai.circuit.{$provider}.last_failure", 0);
            if (time() - $lastFailure >= $this->config['recovery_timeout']) {
                return 'half-open';
            }
        }

        return $state;
    }

    protected function recordSuccess(string $provider): void
    {
        $key = "ai.circuit.{$provider}.success_count";
        $this->cache()->increment($key);
        $count = $this->cache()->get($key, 0);

        if ($count >= $this->config['success_threshold']) {
            $this->resetCircuit($provider);
        }
    }

    protected function recordFailure(string $provider): void
    {
        $key = "ai.circuit.{$provider}.failure_count";
        $this->cache()->increment($key);
        $count = $this->cache()->get($key, 0);
        $this->cache()->put("ai.circuit.{$provider}.last_failure", time(), $this->getCacheTtl());
    }

    protected function getFailureCount(string $provider): int
    {
        return $this->cache()->get("ai.circuit.{$provider}.failure_count", 0);
    }

    protected function tripCircuit(string $provider): void
    {
        $this->cache()->put("ai.circuit.{$provider}.state", 'open', $this->getCacheTtl());

        event(new CircuitTripped($provider));
    }

    protected function resetCircuit(string $provider): void
    {
        $this->cache()->forget("ai.circuit.{$provider}.state");
        $this->cache()->forget("ai.circuit.{$provider}.failure_count");
        $this->cache()->forget("ai.circuit.{$provider}.success_count");
        $this->cache()->forget("ai.circuit.{$provider}.last_failure");
    }

    protected function getCacheTtl(): int
    {
        return $this->config['recovery_timeout'] * 2;
    }

    protected function defaultFallback(string $provider): mixed
    {
        return [
            'error'    => true,
            'message'  => "AI 提供商 {$provider} 暂时不可用，请稍后重试。",
            'fallback' => true,
        ];
    }
}
