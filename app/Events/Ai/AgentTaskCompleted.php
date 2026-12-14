<?php

namespace App\Events\Ai;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AgentTaskCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $batchId,
        public string $agentId,
        public mixed $result,
        public ?string $error = null,
    ) {}
}
