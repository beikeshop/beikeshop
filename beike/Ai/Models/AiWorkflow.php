<?php

namespace Beike\Ai\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * AI 工作流模型
 */
class AiWorkflow extends Model
{
    protected $table = 'ai_workflows';

    protected $fillable = [
        'workflow_id',
        'name',
        'definition',
        'status',
        'result',
        'context',
        'user_id',
        'trace_id',
    ];

    protected $casts = [
        'definition' => 'array',
        'result'     => 'array',
        'context'    => 'array',
    ];

    /**
     * 工作流步骤
     */
    public function steps(): HasMany
    {
        return $this->hasMany(AiWorkflowStep::class, 'workflow_id');
    }

    /**
     * 按状态查询
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * 按用户查询
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
