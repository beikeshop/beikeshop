<?php

namespace Beike\Ai\Services\Tracing;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 分布式追踪器
 */
class Tracer
{
    /**
     * 追踪 ID
     */
    protected string $traceId;

    /**
     * Span 列表
     */
    protected array $spans = [];

    /**
     * 当前活跃的 Span
     */
    protected ?Span $currentSpan = null;

    /**
     * 是否启用
     */
    protected bool $enabled = true;

    public function __construct(?string $traceId = null)
    {
        $this->traceId = $traceId ?? Str::uuid()->toString();
    }

    /**
     * 开始一个新的 Span
     */
    public function startSpan(string $operation, array $attributes = []): Span
    {
        if (! $this->enabled) {
            return new Span('', '', '', $operation);
        }

        $spanId       = Str::uuid()->toString();
        $parentSpanId = $this->currentSpan?->spanId;

        $span = new Span(
            $this->traceId,
            $spanId,
            $parentSpanId,
            $operation,
            $attributes
        );

        $this->spans[$spanId] = $span;
        $this->currentSpan    = $span;

        return $span;
    }

    /**
     * 结束 Span
     */
    public function endSpan(Span $span): void
    {
        if (! $this->enabled) {
            return;
        }

        $span->end();

        // 存储到数据库
        try {
            DB::table('ai_traces')->insert([
                'trace_id'       => $span->traceId,
                'span_id'        => $span->spanId,
                'parent_span_id' => $span->parentSpanId,
                'operation'      => $span->operation,
                'attributes'     => json_encode($span->attributes),
                'events'         => json_encode($span->events),
                'start_time'     => $span->startTime,
                'end_time'       => $span->endTime,
                'duration_ms'    => $span->getDurationMs(),
                'status'         => $span->status,
                'status_message' => $span->statusMessage,
                'created_at'     => now(),
            ]);
        } catch (\Throwable $e) {
            \Log::warning('AI Trace write failed', [
                'trace_id' => $span->traceId,
                'error'    => $e->getMessage(),
            ]);
        }

        // 恢复父 Span
        if ($span->parentSpanId && isset($this->spans[$span->parentSpanId])) {
            $this->currentSpan = $this->spans[$span->parentSpanId];
        } else {
            $this->currentSpan = null;
        }
    }

    /**
     * 记录异常到 Span（简化实现）
     */
    public function recordException(Span $span, \Throwable $exception): void
    {
        $span->setStatus('error', $exception->getMessage());
    }

    /**
     * 获取当前 Span
     */
    public function getCurrentSpan(): ?Span
    {
        return $this->currentSpan;
    }

    /**
     * 获取完整追踪
     */
    public function getTrace(): Trace
    {
        return new Trace($this->traceId, $this->spans);
    }

    /**
     * 获取追踪 ID
     */
    public function getTraceId(): string
    {
        return $this->traceId;
    }

    /**
     * 启用追踪
     */
    public function enable(): self
    {
        $this->enabled = true;

        return $this;
    }

    /**
     * 禁用追踪
     */
    public function disable(): self
    {
        $this->enabled = false;

        return $this;
    }

    /**
     * 是否启用
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
