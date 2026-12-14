<?php

namespace Beike\Ai\Services\Metric;

use Illuminate\Support\Facades\DB;

/**
 * 性能指标收集器
 */
class MetricsCollector
{
    /**
     * 指标前缀
     */
    protected string $prefix = 'ai';

    /**
     * 默认标签
     */
    protected array $defaultTags = [];

    /**
     * 是否启用
     */
    protected bool $enabled = true;

    public function __construct(string $prefix = 'ai', array $defaultTags = [])
    {
        $this->prefix      = $prefix;
        $this->defaultTags = $defaultTags;
    }

    /**
     * 记录 Counter 指标
     */
    public function counter(string $name, int $value = 1, array $tags = []): void
    {
        $this->record('counter', $name, $value, $tags);
    }

    /**
     * 记录 Gauge 指标
     */
    public function gauge(string $name, float $value, array $tags = []): void
    {
        $this->record('gauge', $name, $value, $tags);
    }

    /**
     * 记录 Histogram 指标
     */
    public function histogram(string $name, float $value, array $tags = []): void
    {
        $this->record('histogram', $name, $value, $tags);
    }

    /**
     * 记录时间指标
     */
    public function timing(string $name, float $durationMs, array $tags = []): void
    {
        $this->histogram($name, $durationMs, $tags);
    }

    /**
     * 记录指标
     */
    protected function record(string $type, string $name, float $value, array $tags = []): void
    {
        if (! $this->enabled) {
            return;
        }

        $fullName = $this->prefix . '_' . $name;
        $allTags  = array_merge($this->defaultTags, $tags);

        try {
            DB::table('ai_metrics')->insert([
                'name'      => $fullName,
                'type'      => $type,
                'value'     => $value,
                'tags'      => json_encode($allTags),
                'timestamp' => now(),
            ]);
        } catch (\Throwable $e) {
            \Log::warning('AI Metrics write failed', [
                'metric' => $fullName,
                'error'  => $e->getMessage(),
            ]);
        }
    }

    /**
     * 记录 Agent 执行
     */
    public function recordAgentExecution(string $agentId, float $durationMs, bool $success): void
    {
        $this->counter('agent_executions_total', 1, ['agent' => $agentId]);
        $this->timing('agent_duration_ms', $durationMs, ['agent' => $agentId]);

        if (! $success) {
            $this->counter('agent_errors_total', 1, ['agent' => $agentId]);
        }
    }

    /**
     * 记录工具调用
     */
    public function recordToolCall(string $toolId, float $durationMs, bool $success): void
    {
        $this->counter('tool_calls_total', 1, ['tool' => $toolId]);
        $this->timing('tool_duration_ms', $durationMs, ['tool' => $toolId]);

        if (! $success) {
            $this->counter('tool_errors_total', 1, ['tool' => $toolId]);
        }
    }

    /**
     * 记录 AI 提供商请求
     */
    public function recordProviderRequest(string $provider, int $tokens, float $durationMs): void
    {
        $this->counter('provider_requests_total', 1, ['provider' => $provider]);
        $this->counter('provider_tokens_total', $tokens, ['provider' => $provider]);
        $this->timing('provider_duration_ms', $durationMs, ['provider' => $provider]);
    }

    /**
     * 记录工作流执行
     */
    public function recordWorkflowExecution(string $workflowId, float $durationMs, bool $success): void
    {
        $this->counter('workflow_executions_total', 1, ['workflow' => $workflowId]);
        $this->timing('workflow_duration_ms', $durationMs, ['workflow' => $workflowId]);

        if (! $success) {
            $this->counter('workflow_errors_total', 1, ['workflow' => $workflowId]);
        }
    }

    /**
     * 记录 AI 响应（简化实现）
     */
    public function recordResponse(mixed $response): void
    {
        $this->counter('chat_responses_total', 1);
    }

    /**
     * 设置默认标签
     */
    public function setDefaultTags(array $tags): self
    {
        $this->defaultTags = $tags;

        return $this;
    }

    /**
     * 启用
     */
    public function enable(): self
    {
        $this->enabled = true;

        return $this;
    }

    /**
     * 禁用
     */
    public function disable(): self
    {
        $this->enabled = false;

        return $this;
    }
}
