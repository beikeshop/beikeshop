<?php

namespace App\Events\Ai;

class SessionExpired
{
    public function __construct(
        public string $sessionId,
        public string $userId,
    ) {}
}
