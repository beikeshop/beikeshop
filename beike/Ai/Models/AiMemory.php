<?php

namespace Beike\Ai\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AI 记忆模型
 */
class AiMemory extends Model
{
    protected $table = 'ai_memories';

    protected $fillable = [
        'session_id',
        'key',
        'content',
        'embedding',
        'metadata',
    ];

    protected $casts = [
        'content'  => 'array',
        'metadata' => 'array',
    ];

    /**
     * 根据会话 ID 查询
     */
    public function scopeBySession($query, string $sessionId)
    {
        return $query->where('session_id', $sessionId);
    }

    /**
     * 根据键查询
     */
    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }
}
