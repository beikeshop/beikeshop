<?php

namespace Beike\Ai\Services;

use Carbon\Carbon;

class Session
{
    public function __construct(
        public string $id,
        public string $userId,
        public string $scene,
        public array $context = [],
        public ?Carbon $createdAt = null,
        public ?Carbon $expiresAt = null,
    ) {
        $this->createdAt ??= now();
        $this->expiresAt ??= now()->addHours(24);
    }

    public function isValid(): bool
    {
        return now()->lessThan($this->expiresAt);
    }
}
