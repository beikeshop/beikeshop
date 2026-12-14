<?php

namespace Beike\Ai\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AI 工作流步骤模型
 */
class AiWorkflowStep extends Model
{
    protected $table = 'ai_workflow_steps';

    protected $fillable = [
        'workflow_id',
        'step_id',
        'agent_id',
        'status',
        'input',
        'output',
        'error',
        'retry_count',
        'duration_ms',
    ];

    protected $casts = [
        'input'  => 'array',
        'output' => 'array',
    ];

    /**
     * 所属工作流
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(AiWorkflow::class, 'workflow_id');
    }

    /**
     * 按状态查询
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }
}
