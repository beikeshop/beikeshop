<?php

namespace App\Events\Ai;

class ResponseGenerated
{
    public function __construct(
        public string $conversationId,
        public string $agentScene,
        public string $response,
        public array $usage,
        public array $toolCalls = [],
    ) {}
}
