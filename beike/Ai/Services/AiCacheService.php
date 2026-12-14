<?php

namespace Beike\Ai\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AiCacheService
{
    protected array $strategies = [
        'tool_schema'   => ['ttl' => 3600,  'driver' => 'redis'],
        'agent_config'  => ['ttl' => 600,   'driver' => 'redis'],
        'conversation'  => ['ttl' => 1800,  'driver' => 'redis'],
        'plugin_reg'    => ['ttl' => 0,     'driver' => 'redis'],
        'provider_opts' => ['ttl' => 86400, 'driver' => 'array'],
    ];

    protected array $fallbackDrivers = ['redis', 'database', 'file', 'array'];

    public function remember(string $key, int $ttl, Closure $callback, ?string $driver = null): mixed
    {
        $store = $driver ?? $this->resolveDriver($key);

        return $this->withFallback($store, function ($storeName) use ($key, $ttl, $callback) {
            return Cache::store($storeName)->remember("ai.{$key}", $ttl, $callback);
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $driver = $this->resolveDriver($key);

        return $this->withFallback($driver, function ($storeName) use ($key, $default) {
            return Cache::store($storeName)->get("ai.{$key}", $default);
        }, $default);
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        if ($ttl === null) {
            $ttl = $this->resolveTtl($key);
        }

        $driver = $this->resolveDriver($key);

        return $this->withFallback($driver, function ($storeName) use ($key, $value, $ttl) {
            if ($ttl === 0) {
                return Cache::store($storeName)->forever("ai.{$key}", $value);
            }

            return Cache::store($storeName)->put("ai.{$key}", $value, $ttl);
        }, false);
    }

    public function forever(string $key, mixed $value): bool
    {
        $driver = $this->resolveDriver($key);

        return $this->withFallback($driver, function ($storeName) use ($key, $value) {
            return Cache::store($storeName)->forever("ai.{$key}", $value);
        }, false);
    }

    public function forget(string $key): bool
    {
        $driver = $this->resolveDriver($key);

        return $this->withFallback($driver, function ($storeName) use ($key) {
            return Cache::store($storeName)->forget("ai.{$key}");
        }, false);
    }

    public function has(string $key): bool
    {
        $driver = $this->resolveDriver($key);

        return $this->withFallback($driver, function ($storeName) use ($key) {
            return Cache::store($storeName)->has("ai.{$key}");
        }, false);
    }

    /**
     * 尝试使用降级缓存驱动执行操作
     * 如果主驱动失败，依次尝试降级驱动列表
     */
    protected function withFallback(string $primaryDriver, Closure $operation, mixed $defaultOnError = null): mixed
    {
        $driversToTry = $this->getFallbackDrivers($primaryDriver);

        foreach ($driversToTry as $driver) {
            try {
                return $operation($driver);
            } catch (\Throwable $e) {
                // Log::warning('AiCacheService: 缓存驱动 [{driver}] 失败，尝试降级', [
                //     'driver'         => $driver,
                //     'error'          => $e->getMessage(),
                //     'fallback_chain' => $driversToTry,
                // ]);

                // 如果是最后一个驱动，重新抛出异常或返回默认值
                if ($driver === end($driversToTry)) {
                    if ($defaultOnError !== null) {
                        return $defaultOnError;
                    }

                    throw $e;
                }
            }
        }

        return $defaultOnError;
    }

    /**
     * 获取降级驱动列表，主驱动在最前面
     */
    protected function getFallbackDrivers(string $primaryDriver): array
    {
        // 确保主驱动在列表最前面，其余按优先级排序
        $drivers = [$primaryDriver];

        foreach ($this->fallbackDrivers as $fallback) {
            if ($fallback !== $primaryDriver && ! in_array($fallback, $drivers)) {
                $drivers[] = $fallback;
            }
        }

        return $drivers;
    }

    protected function resolveDriver(string $key): string
    {
        foreach ($this->strategies as $group => $config) {
            if (str_starts_with($key, $group)) {
                return $config['driver'];
            }
        }

        return 'redis';
    }

    protected function resolveTtl(string $key): ?int
    {
        foreach ($this->strategies as $group => $config) {
            if (str_starts_with($key, $group)) {
                return $config['ttl'] === 0 ? null : $config['ttl'];
            }
        }

        return 3600;
    }
}
