<?php

namespace Beike\Ai\Services\Workflow;

use App\Events\Ai\AgentTaskCompleted;
use Beike\Ai\Services\AiExtensionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * Agent 任务包装器
 * 支持同步执行和队列异步执行
 */
class AgentTaskPromise implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $batchId;

    protected string $agentId;

    protected string $input;

    protected ?string $cacheKey = null;

    protected mixed $result = null;

    protected bool $executed = false;

    protected ?\Throwable $error = null;

    public function __construct(string $batchId, string $agentId, string $input, ?string $cacheKey = null)
    {
        $this->batchId  = $batchId;
        $this->agentId  = $agentId;
        $this->input    = $input;
        $this->cacheKey = $cacheKey;
    }

    /**
     * 同步执行并等待结果
     */
    public function await(AiExtensionService $extensionService): mixed
    {
        if ($this->executed) {
            if ($this->error) {
                throw $this->error;
            }

            return $this->result;
        }

        try {
            $agent          = $extensionService->agent($this->agentId);
            $this->result   = $agent->prompt($this->input);
            $this->executed = true;
        } catch (\Throwable $e) {
            $this->error    = $e;
            $this->executed = true;

            throw $e;
        }

        return $this->result;
    }

    /**
     * 队列执行入口
     */
    public function handle(AiExtensionService $extensionService): void
    {
        try {
            $agent          = $extensionService->agent($this->agentId);
            $this->result   = $agent->prompt($this->input);
            $this->executed = true;

            if ($this->cacheKey) {
                Cache::put($this->cacheKey, [
                    'result' => $this->result,
                ], 300);
            }

            AgentTaskCompleted::dispatch($this->batchId, $this->agentId, $this->result);
        } catch (\Throwable $e) {
            $this->error    = $e;
            $this->executed = true;

            if ($this->cacheKey) {
                Cache::put($this->cacheKey, [
                    'error'     => $e->getMessage(),
                    'exception' => get_class($e),
                ], 300);
            }

            AgentTaskCompleted::dispatch($this->batchId, $this->agentId, null, $e->getMessage());

            throw $e;
        }
    }

    /**
     * 获取 Agent ID
     */
    public function getAgentId(): string
    {
        return $this->agentId;
    }

    /**
     * 获取输入
     */
    public function getInput(): string
    {
        return $this->input;
    }

    /**
     * 是否已执行
     */
    public function isExecuted(): bool
    {
        return $this->executed;
    }

    /**
     * 获取错误
     */
    public function getError(): ?\Throwable
    {
        return $this->error;
    }
}
