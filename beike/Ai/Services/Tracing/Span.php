<?php

namespace Beike\Ai\Services\Tracing;

/**
 * 追踪 Span
 */
class Span
{
    /**
     * 追踪 ID
     */
    public string $traceId;

    /**
     * Span ID
     */
    public string $spanId;

    /**
     * 父 Span ID
     */
    public ?string $parentSpanId;

    /**
     * 操作名称
     */
    public string $operation;

    /**
     * 开始时间（微秒）
     */
    public float $startTime;

    /**
     * 结束时间（微秒）
     */
    public ?float $endTime = null;

    /**
     * 属性
     */
    public array $attributes = [];

    /**
     * 事件
     */
    public array $events = [];

    /**
     * 状态
     */
    public string $status = 'ok';

    /**
     * 状态消息
     */
    public ?string $statusMessage = null;

    public function __construct(
        string $traceId,
        string $spanId,
        ?string $parentSpanId,
        string $operation,
        array $attributes = []
    ) {
        $this->traceId      = $traceId;
        $this->spanId       = $spanId;
        $this->parentSpanId = $parentSpanId;
        $this->operation    = $operation;
        $this->attributes   = $attributes;
        $this->startTime    = microtime(true);
    }

    /**
     * 设置属性
     */
    public function setAttribute(string $key, mixed $value): self
    {
        $this->attributes[$key] = $value;

        return $this;
    }

    /**
     * 添加事件
     */
    public function addEvent(string $name, array $attributes = []): self
    {
        $this->events[] = [
            'name'       => $name,
            'timestamp'  => microtime(true),
            'attributes' => $attributes,
        ];

        return $this;
    }

    /**
     * 设置状态
     */
    public function setStatus(string $status, ?string $message = null): self
    {
        $this->status        = $status;
        $this->statusMessage = $message;

        return $this;
    }

    /**
     * 设置错误
     */
    public function setError(string $message): self
    {
        $this->status        = 'error';
        $this->statusMessage = $message;

        return $this;
    }

    /**
     * 结束 Span
     */
    public function end(): void
    {
        if ($this->endTime === null) {
            $this->endTime = microtime(true);
        }
    }

    /**
     * 获取持续时间（毫秒）
     */
    public function getDurationMs(): float
    {
        if ($this->endTime === null) {
            return 0;
        }

        return ($this->endTime - $this->startTime) * 1000;
    }

    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'trace_id'       => $this->traceId,
            'span_id'        => $this->spanId,
            'parent_span_id' => $this->parentSpanId,
            'operation'      => $this->operation,
            'start_time'     => $this->startTime,
            'end_time'       => $this->endTime,
            'duration_ms'    => $this->getDurationMs(),
            'attributes'     => $this->attributes,
            'events'         => $this->events,
            'status'         => $this->status,
            'status_message' => $this->statusMessage,
        ];
    }
}
