<?php

namespace Beike\Console\Commands;

use Beike\Ai\Services\Workflow\AgentOrchestrator;
use Illuminate\Console\Command;

class ApproveWorkflowCommand extends Command
{
    protected $signature = 'ai:workflow:approve {workflowId} {stepId} {--reject}';

    protected $description = 'Approve or reject a pending workflow step';

    public function handle(AgentOrchestrator $orchestrator): int
    {
        $workflowId = $this->argument('workflowId');
        $stepId     = $this->argument('stepId');
        $approved   = ! $this->option('reject');

        $orchestrator->approveStep($workflowId, $stepId, $approved);

        $this->info($approved ? "Step '{$stepId}' approved for workflow '{$workflowId}'." : "Step '{$stepId}' rejected for workflow '{$workflowId}'.");

        return Command::SUCCESS;
    }
}
