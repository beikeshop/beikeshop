<?php

namespace Beike\Ai\Support;

use Illuminate\Support\Facades\RateLimiter as LaravelRateLimiter;

class RateLimiter
{
    public function __construct(
        protected ?LaravelRateLimiter $limiter = null
    ) {
        $this->limiter = $limiter ?? app(LaravelRateLimiter::class);
    }

    public function attempt(string $key, int $maxAttempts, int $decaySeconds = 60): bool
    {
        if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
            return false;
        }

        $this->limiter->hit($key, $decaySeconds);

        return true;
    }

    public function availableIn(string $key): int
    {
        return $this->limiter->availableIn($key);
    }

    public function clear(string $key): void
    {
        $this->limiter->clear($key);
    }
}
