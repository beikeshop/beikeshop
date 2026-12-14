<?php

namespace Beike\Ai\Services;

use Beike\Ai\Support\CircuitBreaker;
use Illuminate\Support\Facades\Cache;

class AiProviderService
{
    protected array $fallbackChain = [
        'openai'     => ['anthropic', 'gemini'],
        'anthropic'  => ['openai', 'gemini'],
        'gemini'     => ['openai', 'anthropic'],
        'deepseek'   => ['openai'],
        'ollama'     => ['openai', 'deepseek'],
    ];

    public function __construct(
        protected CircuitBreaker $circuitBreaker,
        protected AiCacheService $cache
    ) {}

    public function executeWithFallback(callable $operation, string $primaryProvider): mixed
    {
        try {
            return $this->circuitBreaker->execute(
                $operation,
                $primaryProvider,
                function () use ($operation, $primaryProvider) {
                    return $this->tryFallbacks($operation, $primaryProvider);
                }
            );
        } catch (\RuntimeException $e) {
            if (str_starts_with($e->getMessage(), 'All AI providers failed')) {
                return $this->handleCompleteFailure($e, $primaryProvider);
            }

            return $this->handlePartialFailure($e, $primaryProvider);
        } catch (\Exception $e) {
            return $this->handlePartialFailure($e, $primaryProvider);
        }
    }

    protected function tryFallbacks(callable $operation, string $primaryProvider): mixed
    {
        $fallbacks       = $this->fallbackChain[$primaryProvider] ?? [];
        $failedProviders = [];

        foreach ($fallbacks as $provider) {
            try {
                $result = $this->circuitBreaker->execute(
                    $operation,
                    $provider,
                );

                // 如果成功，记录日志但不再次触发事件
                return $result;
            } catch (\Exception $e) {
                $failedProviders[] = $provider;

                continue;
            }
        }

        throw new \RuntimeException("All AI providers failed for primary provider: {$primaryProvider}");
    }

    protected function handleCompleteFailure(\Exception $e, string $primaryProvider): mixed
    {
        $error = new AiProviderError(
            isPartialFailure: false,
            isCompleteFailure: true,
            message: "所有 AI 提供商均失败：{$e->getMessage()}",
            primaryProvider: $primaryProvider,
            failedProviders: array_merge([$primaryProvider], $this->fallbackChain[$primaryProvider] ?? []),
        );

        // 可以在此触发通知管理员的事件
        // event(new AllProvidersFailed($error));

        return [
            'error'         => true,
            'critical'      => true,
            'message'       => $error->message,
            'provider'      => $primaryProvider,
            'failed_chain'  => $error->failedProviders,
        ];
    }

    protected function handlePartialFailure(\Exception $e, string $primaryProvider): mixed
    {
        $error = new AiProviderError(
            isPartialFailure: true,
            isCompleteFailure: false,
            message: "AI 服务暂时不可用：{$e->getMessage()}",
            primaryProvider: $primaryProvider,
        );

        return [
            'error'    => true,
            'critical' => false,
            'message'  => $error->message,
            'provider' => $primaryProvider,
        ];
    }

    public function getProviderStatus(string $provider): array
    {
        $store = config('ai.cache_store', 'redis');
        $cache = Cache::store($store);

        return [
            'provider'      => $provider,
            'state'         => $cache->get("ai.circuit.{$provider}.state", 'closed'),
            'failure_count' => $cache->get("ai.circuit.{$provider}.failure_count", 0),
            'last_failure'  => $cache->get("ai.circuit.{$provider}.last_failure"),
        ];
    }
}
