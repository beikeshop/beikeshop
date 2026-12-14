<?php

namespace App\Events\Ai;

class ToolInvoked
{
    public function __construct(
        public string $conversationId,
        public string $toolName,
        public array $arguments,
        public mixed $result,
        public int $durationMS,
        public ?\Exception $error = null,
    ) {}
}
