<?php

namespace Beike\Ai\Services\Tracing;

/**
 * 完整追踪
 */
class Trace
{
    /**
     * 追踪 ID
     */
    public string $traceId;

    /**
     * Span 列表
     */
    public array $spans;

    public function __construct(string $traceId, array $spans = [])
    {
        $this->traceId = $traceId;
        $this->spans   = $spans;
    }

    /**
     * 获取根 Span
     */
    public function getRootSpan(): ?Span
    {
        foreach ($this->spans as $span) {
            if ($span->parentSpanId === null) {
                return $span;
            }
        }

        return null;
    }

    /**
     * 获取总持续时间
     */
    public function getTotalDurationMs(): float
    {
        $rootSpan = $this->getRootSpan();

        return $rootSpan ? $rootSpan->getDurationMs() : 0;
    }

    /**
     * 构建 Span 树
     */
    public function buildTree(): array
    {
        $spanMap = [];
        foreach ($this->spans as $span) {
            $spanMap[$span->spanId] = $span;
        }

        $tree = [];
        foreach ($this->spans as $span) {
            $node             = $span->toArray();
            $node['children'] = [];

            if ($span->parentSpanId === null) {
                $tree[] = $node;
            } elseif (isset($spanMap[$span->parentSpanId])) {
                // 添加到父节点的 children
                // 简化实现，实际需要递归构建
            }
        }

        return $tree;
    }

    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'trace_id'          => $this->traceId,
            'spans'             => array_map(fn ($span) => $span->toArray(), $this->spans),
            'total_duration_ms' => $this->getTotalDurationMs(),
        ];
    }
}
