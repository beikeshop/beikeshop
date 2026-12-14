<?php

namespace Beike\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * AI 提供商模型
 *
 * @property int                             $id
 * @property string                          $key
 * @property string                          $name
 * @property string                          $driver
 * @property string|null                     $api_key
 * @property string|null                     $api_url
 * @property bool                            $enabled
 * @property int                             $sort_order
 * @property array|null                      $models
 * @property array|null                      $extra
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class AiProvider extends Model
{
    protected $table = 'ai_providers';

    protected $fillable = [
        'key',
        'name',
        'driver',
        'protocol',
        'api_key',
        'api_url',
        'enabled',
        'sort_order',
        'models',
        'extra',
    ];

    protected $casts = [
        'enabled'    => 'boolean',
        'sort_order' => 'integer',
        'models'     => 'array',
        'extra'      => 'array',
    ];

    /**
     * 获取所有启用的提供商，按排序排序
     */
    public static function enabled(): Builder
    {
        return static::query()
            ->where('enabled', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * 获取指定提供商的模型列表
     */
    public function getModels(): array
    {
        return $this->models ?? [];
    }

    /**
     * 获取指定提供商的默认模型
     */
    public function getDefaultModel(): ?string
    {
        $models = $this->getModels();

        return array_key_first($models);
    }

    /**
     * 获取提供商的 API 配置（用于 Laravel AI SDK）
     */
    public function toApiConfig(): array
    {
        $config = [
            'driver' => $this->driver,
            'protocol' => $this->protocol ?: 'openai_chat_completions',
        ];

        if ($this->api_key !== null && $this->api_key !== '') {
            $config['key'] = $this->api_key;
        }

        if ($this->api_url !== null && $this->api_url !== '') {
            $config['url'] = $this->api_url;
        }

        if (is_array($this->extra)) {
            $config = array_merge($config, $this->extra);
        }

        return $config;
    }
}
