<?php

namespace Beike\Ai\Services\Workflow;

/**
 * 委托结果
 */
class DelegationResult
{
    /**
     * 委托 ID
     */
    public string $delegationId;

    /**
     * 委托方 Agent ID
     */
    public string $fromAgent;

    /**
     * 受托方 Agent ID
     */
    public string $toAgent;

    /**
     * 任务内容
     */
    public string $task;

    /**
     * 执行结果
     */
    public mixed $result;

    /**
     * 是否成功
     */
    public bool $success;

    /**
     * 错误信息
     */
    public ?string $error;

    /**
     * 执行时长（毫秒）
     */
    public float $durationMs;

    /**
     * 上下文数据
     */
    public array $context;

    public function __construct(
        string $delegationId,
        string $fromAgent,
        string $toAgent,
        string $task,
        mixed $result,
        bool $success,
        ?string $error = null,
        float $durationMs = 0.0,
        array $context = []
    ) {
        $this->delegationId = $delegationId;
        $this->fromAgent    = $fromAgent;
        $this->toAgent      = $toAgent;
        $this->task         = $task;
        $this->result       = $result;
        $this->success      = $success;
        $this->error        = $error;
        $this->durationMs   = $durationMs;
        $this->context      = $context;
    }

    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'delegation_id' => $this->delegationId,
            'from_agent'    => $this->fromAgent,
            'to_agent'      => $this->toAgent,
            'task'          => $this->task,
            'result'        => $this->result,
            'success'       => $this->success,
            'error'         => $this->error,
            'duration_ms'   => $this->durationMs,
            'context'       => $this->context,
        ];
    }

    /**
     * 是否成功
     */
    public function isSuccessful(): bool
    {
        return $this->success;
    }

    /**
     * 获取结果
     */
    public function getResult(): mixed
    {
        return $this->result;
    }
}
