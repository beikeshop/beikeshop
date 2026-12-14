<?php

namespace Beike\Ai\Services\Workflow;

use Closure;

/**
 * 工作流步骤
 */
class WorkflowStep
{
    public string $id;

    public string $agentId;

    public array $dependencies;

    public ?Closure $condition;

    public ?Closure $transformer;

    public int $timeout;

    public array $config;

    /**
     * 失败重试次数
     */
    public int $retryCount;

    /**
     * 重试间隔（毫秒）
     */
    public int $retryDelay;

    /**
     * 是否需要人工审批
     */
    public bool $approvalRequired = false;

    /**
     * 审批提示信息
     */
    public string $approvalMessage = '';

    public function __construct(
        string $id,
        string $agentId,
        array $dependencies = [],
        ?Closure $condition = null,
        ?Closure $transformer = null,
        int $timeout = 60,
        array $config = [],
        int $retryCount = 0,
        int $retryDelay = 1000
    ) {
        $this->id           = $id;
        $this->agentId      = $agentId;
        $this->dependencies = $dependencies;
        $this->condition    = $condition;
        $this->transformer  = $transformer;
        $this->timeout      = $timeout;
        $this->config       = $config;
        $this->retryCount   = $retryCount;
        $this->retryDelay   = $retryDelay;
    }
}
