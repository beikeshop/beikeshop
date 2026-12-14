<?php

namespace Beike\Ai\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AI 指标模型
 */
class AiMetric extends Model
{
    protected $table = 'ai_metrics';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'type',
        'value',
        'tags',
        'timestamp',
    ];

    protected $casts = [
        'tags' => 'array',
    ];

    /**
     * 按名称查询
     */
    public function scopeByName($query, string $name)
    {
        return $query->where('name', $name);
    }

    /**
     * 按类型查询
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Counter 类型
     */
    public function scopeCounters($query)
    {
        return $query->where('type', 'counter');
    }

    /**
     * Gauge 类型
     */
    public function scopeGauges($query)
    {
        return $query->where('type', 'gauge');
    }

    /**
     * Histogram 类型
     */
    public function scopeHistograms($query)
    {
        return $query->where('type', 'histogram');
    }
}
