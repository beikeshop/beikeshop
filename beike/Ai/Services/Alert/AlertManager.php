<?php

namespace Beike\Ai\Services\Alert;

use Illuminate\Support\Facades\Log;

/**
 * 告警管理器
 */
class AlertManager
{
    /**
     * 告警规则
     */
    protected array $rules = [];

    /**
     * 通知渠道
     */
    protected array $channels = [];

    public function __construct()
    {
        $this->initializeDefaultRules();
    }

    /**
     * 初始化默认规则
     */
    protected function initializeDefaultRules(): void
    {
        $this->rules = [
            'error_rate' => [
                'name'      => '错误率告警',
                'condition' => fn ($value) => $value > 5,
                'message'   => '错误率超过 5%',
            ],
            'circuit_breaker' => [
                'name'      => '断路器告警',
                'condition' => fn ($value) => $value === 'open',
                'message'   => '断路器已打开',
            ],
            'token_quota' => [
                'name'      => 'Token 配额告警',
                'condition' => fn ($value) => $value > 80,
                'message'   => 'Token 配额使用超过 80%',
            ],
            'response_time' => [
                'name'      => '响应时间告警',
                'condition' => fn ($value) => $value > 5000,
                'message'   => '响应时间 P95 超过 5s',
            ],
        ];
    }

    /**
     * 检查规则
     */
    public function checkRules(array $metrics): array
    {
        $alerts = [];

        foreach ($this->rules as $ruleId => $rule) {
            if (isset($metrics[$ruleId])) {
                $value = $metrics[$ruleId];

                if ($rule['condition']($value)) {
                    $alerts[] = [
                        'rule_id'   => $ruleId,
                        'name'      => $rule['name'],
                        'message'   => $rule['message'],
                        'value'     => $value,
                        'timestamp' => now(),
                    ];
                }
            }
        }

        return $alerts;
    }

    /**
     * 触发告警
     */
    public function triggerAlert(array $alert): void
    {
        Log::warning('AI Alert triggered', $alert);

        $this->sendNotification($alert);
    }

    /**
     * 发送通知
     */
    protected function sendNotification(array $alert): void
    {
        foreach ($this->channels as $channel) {
            try {
                match ($channel['type']) {
                    'mail'    => $this->sendMail($alert, $channel),
                    'webhook' => $this->sendWebhook($alert, $channel),
                    'log'     => $this->sendLog($alert, $channel),
                    default   => null,
                };
            } catch (\Throwable $e) {
                Log::error('Failed to send alert notification', [
                    'channel' => $channel,
                    'error'   => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * 发送邮件
     */
    protected function sendMail(array $alert, array $channel): void
    {
        // 简化实现
        Log::info('Alert email sent', [
            'to'    => $channel['to'] ?? [],
            'alert' => $alert,
        ]);
    }

    /**
     * 发送 Webhook
     */
    protected function sendWebhook(array $alert, array $channel): void
    {
        // 简化实现
        Log::info('Alert webhook sent', [
            'url'   => $channel['url'] ?? '',
            'alert' => $alert,
        ]);
    }

    /**
     * 记录日志
     */
    protected function sendLog(array $alert, array $channel): void
    {
        Log::channel($channel['channel'] ?? 'stack')->warning('Alert', $alert);
    }

    /**
     * 添加通知渠道
     */
    public function addChannel(string $type, array $config): self
    {
        $this->channels[] = array_merge(['type' => $type], $config);

        return $this;
    }

    /**
     * 添加告警规则
     */
    public function addRule(string $id, string $name, callable $condition, string $message): self
    {
        $this->rules[$id] = [
            'name'      => $name,
            'condition' => $condition,
            'message'   => $message,
        ];

        return $this;
    }
}
