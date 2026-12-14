<?php

namespace Beike\Listeners;

use App\Events\Ai\AgentTaskCompleted;
use Beike\Ai\Services\Logging\StructuredAiLogger;

class AgentTaskCompletedListener
{
    public function handle(AgentTaskCompleted $event): void
    {
        $logger = app(StructuredAiLogger::class);
        $logger->logInfo('Agent task completed', [
            'batch_id' => $event->batchId,
            'agent_id' => $event->agentId,
            'success'  => $event->error === null,
            'error'    => $event->error,
        ]);
    }
}
