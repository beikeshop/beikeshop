<?php

namespace Beike\Ai\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AI 追踪模型
 */
class AiTrace extends Model
{
    protected $table = 'ai_traces';

    public $timestamps = false;

    protected $fillable = [
        'trace_id',
        'span_id',
        'parent_span_id',
        'operation',
        'attributes',
        'events',
        'start_time',
        'end_time',
        'duration_ms',
        'status',
        'status_message',
    ];

    protected $casts = [
        'attributes' => 'array',
        'events'     => 'array',
    ];

    /**
     * 按追踪 ID 查询
     */
    public function scopeByTrace($query, string $traceId)
    {
        return $query->where('trace_id', $traceId);
    }

    /**
     * 根 Span（无父 Span）
     */
    public function scopeRootSpans($query)
    {
        return $query->whereNull('parent_span_id');
    }
}
