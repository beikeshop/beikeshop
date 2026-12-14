<?php

namespace Beike\Ai\Services\Memory;

use Illuminate\Support\Facades\Cache;

class PersistentSharedMemory
{
    protected string $scope;

    protected int $ttl;

    protected string $cacheStore;

    public function __construct(string $scope, int $ttl = 3600, ?string $cacheStore = null)
    {
        $this->scope      = $scope;
        $this->ttl        = $ttl;
        $this->cacheStore = $cacheStore ?? config('ai.cache_store', 'redis');
    }

    public function put(string $key, mixed $value): void
    {
        $cacheKey = "shared_memory.{$this->scope}.{$key}";

        $keyListKey = "shared_memory.{$this->scope}.__keys__";
        $keys       = $this->cache()->get($keyListKey, []);
        if (! in_array($key, $keys)) {
            $keys[] = $key;
            $this->cache()->put($keyListKey, $keys, $this->ttl);
        }

        $this->cache()->put($cacheKey, $value, $this->ttl);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $cacheKey = "shared_memory.{$this->scope}.{$key}";

        return $this->cache()->get($cacheKey, $default);
    }

    public function has(string $key): bool
    {
        $cacheKey = "shared_memory.{$this->scope}.{$key}";

        return $this->cache()->has($cacheKey);
    }

    public function all(): array
    {
        $keyListKey = "shared_memory.{$this->scope}.__keys__";
        $keys       = $this->cache()->get($keyListKey, []);
        $data       = [];

        foreach ($keys as $key) {
            $cacheKey = "shared_memory.{$this->scope}.{$key}";
            if ($this->cache()->has($cacheKey)) {
                $data[$key] = $this->cache()->get($cacheKey);
            }
        }

        return $data;
    }

    public function scope(): string
    {
        return $this->scope;
    }

    public function clear(): void
    {
        $keyListKey = "shared_memory.{$this->scope}.__keys__";
        $keys       = $this->cache()->get($keyListKey, []);

        foreach ($keys as $key) {
            $this->cache()->forget("shared_memory.{$this->scope}.{$key}");
        }

        $this->cache()->forget($keyListKey);
    }

    protected function cache()
    {
        return Cache::store($this->cacheStore);
    }
}
