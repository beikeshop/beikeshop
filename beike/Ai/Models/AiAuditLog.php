<?php

namespace Beike\Ai\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AI 审计日志模型
 */
class AiAuditLog extends Model
{
    protected $table = 'ai_audit_logs';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'resource_type',
        'resource_id',
        'params',
        'result',
        'status',
        'error',
        'ip_address',
        'user_agent',
        'trace_id',
    ];

    protected $casts = [
        'params' => 'array',
        'result' => 'array',
    ];

    /**
     * 按用户查询
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * 按动作查询
     */
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * 按资源类型查询
     */
    public function scopeByResourceType($query, string $resourceType)
    {
        return $query->where('resource_type', $resourceType);
    }
}
