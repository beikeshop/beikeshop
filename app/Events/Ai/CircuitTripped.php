<?php

namespace App\Events\Ai;

use Illuminate\Foundation\Events\Dispatchable;

class CircuitTripped
{
    use Dispatchable;

    public function __construct(
        public string $provider
    ) {}
}
