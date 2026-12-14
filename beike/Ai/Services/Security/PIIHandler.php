<?php

namespace Beike\Ai\Services\Security;

use Illuminate\Support\Facades\Log;

/**
 * PII 检测与处理
 */
class PIIHandler
{
    /**
     * PII 模式
     */
    protected array $patterns = [];

    /**
     * 脱敏策略
     */
    protected string $redactionStrategy = 'partial';

    public function __construct()
    {
        $this->initializePatterns();
    }

    /**
     * 初始化 PII 模式
     */
    protected function initializePatterns(): void
    {
        $this->patterns = [
            'email'       => '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/',
            'phone_cn'    => '/(?:\+?86)?1[3-9]\d{9}/',
            'phone_intl'  => '/\+?[1-9]\d{1,14}/',
            'id_card_cn'  => '/\d{17}[\dXx]/',
            'credit_card' => '/\d{4}[\s-]?\d{4}[\s-]?\d{4}[\s-]?\d{4}/',
            'ssn'         => '/\d{3}-\d{2}-\d{4}/',
            'ip_address'  => '/\b(?:\d{1,3}\.){3}\d{1,3}\b/',
            'mac_address' => '/([0-9A-Fa-f]{2}[:-]){5}([0-9A-Fa-f]{2})/',
        ];
    }

    /**
     * 检测 PII
     */
    public function detect(string $text): array
    {
        $detected = [];

        foreach ($this->patterns as $type => $pattern) {
            preg_match_all($pattern, $text, $matches);

            if (! empty($matches[0])) {
                $detected[$type] = [
                    'type'   => $type,
                    'count'  => count($matches[0]),
                    'values' => array_unique($matches[0]),
                ];
            }
        }

        return $detected;
    }

    /**
     * 脱敏处理
     */
    public function redact(string $text, array $types = []): string
    {
        $typesToRedact = empty($types) ? array_keys($this->patterns) : $types;

        foreach ($typesToRedact as $type) {
            if (! isset($this->patterns[$type])) {
                continue;
            }

            $text = preg_replace_callback(
                $this->patterns[$type],
                fn ($match) => $this->redactValue($match[0], $type),
                $text
            );
        }

        return $text;
    }

    /**
     * 脱敏单个值
     */
    protected function redactValue(string $value, string $type): string
    {
        $length = strlen($value);

        switch ($this->redactionStrategy) {
            case 'full':
                return str_repeat('*', $length);

            case 'hash':
                return '[REDACTED:' . substr(hash('sha256', $value), 0, 8) . ']';

            case 'partial':
            default:
                return $this->partialRedact($value, $type);
        }
    }

    /**
     * 部分脱敏
     */
    protected function partialRedact(string $value, string $type): string
    {
        switch ($type) {
            case 'email':
                $parts   = explode('@', $value);
                $name    = $parts[0];
                $domain  = $parts[1];
                $nameLen = strlen($name);

                return substr($name, 0, 2) . str_repeat('*', $nameLen - 2) . '@' . $domain;

            case 'phone_cn':
            case 'phone_intl':
                return substr($value, 0, 3) . '****' . substr($value, -4);

            case 'id_card_cn':
                return substr($value, 0, 6) . '********' . substr($value, -4);

            case 'credit_card':
                return '****-****-****-' . substr($value, -4);

            default:
                $len = strlen($value);

                return substr($value, 0, 2) . str_repeat('*', $len - 4) . substr($value, -2);
        }
    }

    /**
     * 记录 PII 访问
     */
    public function logPIIAccess(int $userId, string $dataType, array $context = []): void
    {
        Log::info('PII access logged', [
            'user_id'   => $userId,
            'data_type' => $dataType,
            'timestamp' => now(),
            'context'   => $context,
        ]);
    }

    /**
     * 设置脱敏策略
     */
    public function setRedactionStrategy(string $strategy): self
    {
        $this->redactionStrategy = $strategy;

        return $this;
    }

    /**
     * 添加自定义模式
     */
    public function addPattern(string $type, string $pattern): self
    {
        $this->patterns[$type] = $pattern;

        return $this;
    }

    /**
     * 检查是否包含 PII
     */
    public function hasPII(string $text): bool
    {
        return ! empty($this->detect($text));
    }
}
