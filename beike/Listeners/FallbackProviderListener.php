<?php

namespace Beike\Listeners;

use App\Events\Ai\CircuitTripped;
use Illuminate\Support\Facades\Log;

class FallbackProviderListener
{
    public function handle(CircuitTripped $event): void
    {
        Log::warning('AI Provider circuit breaker tripped', [
            'provider'  => $event->provider,
            'timestamp' => now()->toISOString(),
        ]);
    }
}
