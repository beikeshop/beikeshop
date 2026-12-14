<?php

namespace Beike\Ai\Services\Workflow;

/**
 * 工作流执行结果
 */
class WorkflowResult
{
    public string $workflowId;

    public bool $success;

    public array $stepResults;

    public array $errors;

    public float $durationMs;

    public array $metadata;

    public function __construct(
        string $workflowId,
        bool $success,
        array $stepResults = [],
        array $errors = [],
        float $durationMs = 0.0,
        array $metadata = []
    ) {
        $this->workflowId  = $workflowId;
        $this->success     = $success;
        $this->stepResults = $stepResults;
        $this->errors      = $errors;
        $this->durationMs  = $durationMs;
        $this->metadata    = $metadata;
    }

    public function toArray(): array
    {
        return [
            'workflow_id'  => $this->workflowId,
            'success'      => $this->success,
            'step_results' => $this->stepResults,
            'errors'       => $this->errors,
            'duration_ms'  => $this->durationMs,
            'metadata'     => $this->metadata,
        ];
    }

    public function getStepResult(string $stepId): mixed
    {
        return $this->stepResults[$stepId] ?? null;
    }

    public function hasErrors(): bool
    {
        return ! empty($this->errors);
    }
}
