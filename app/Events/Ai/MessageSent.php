<?php

namespace App\Events\Ai;

class MessageSent
{
    public function __construct(
        public string $conversationId,
        public string $messageId,
        public string $role,
        public string $content,
        public array $metadata = [],
    ) {}
}
