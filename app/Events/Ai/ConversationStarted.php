<?php

namespace App\Events\Ai;

class ConversationStarted
{
    public function __construct(
        public string $conversationId,
        public string $scene,
        public int $userId,
        public ?string $ip = null,
        public ?string $userAgent = null,
    ) {}
}
