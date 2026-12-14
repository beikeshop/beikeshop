<?php

namespace Beike\Ai\Support;

use Illuminate\Support\Facades\Cache;

class McpRateLimiter
{
    private string $prefix = 'mcp_rate:';

    private int $defaultWindow = 60;

    public function check(string $apiKey, int $limit, ?int $window = null): array
    {
        $key    = $this->prefix . $apiKey;
        $window = $window ?? $this->defaultWindow;
        $count  = Cache::get($key, 0);

        if ($count >= $limit) {
            return [
                'limited'   => true,
                'count'     => $count,
                'limit'     => $limit,
                'remaining' => 0,
            ];
        }

        $newCount = Cache::increment($key);

        if ($newCount === 1) {
            Cache::put($key, 1, $window);
        }

        return [
            'limited'   => $newCount > $limit,
            'count'     => $newCount,
            'limit'     => $limit,
            'remaining' => max(0, $limit - $newCount),
        ];
    }

    public function isLimited(string $apiKey, int $limit): bool
    {
        $key   = $this->prefix . $apiKey;
        $count = Cache::get($key, 0);

        return $count >= $limit;
    }

    public function remaining(string $apiKey, int $limit): int
    {
        $key   = $this->prefix . $apiKey;
        $count = Cache::get($key, 0);

        return max(0, $limit - $count);
    }

    public function reset(string $apiKey): void
    {
        $key = $this->prefix . $apiKey;
        Cache::forget($key);
    }
}
