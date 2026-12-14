<?php

namespace Beike\Ai\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AI 提示词模型
 */
class AiPrompt extends Model
{
    protected $table = 'ai_prompts';

    protected $fillable = [
        'name',
        'version',
        'content',
        'variables',
        'metadata',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'variables' => 'array',
        'metadata'  => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * 按名称查询
     */
    public function scopeByName($query, string $name)
    {
        return $query->where('name', $name);
    }

    /**
     * 按版本查询
     */
    public function scopeByVersion($query, string $version)
    {
        return $query->where('version', $version);
    }

    /**
     * 仅活跃版本
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
