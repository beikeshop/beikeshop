<?php

namespace Beike\Ai\Services\Security;

/**
 * 提示词注入威胁评估
 */
class ThreatAssessment
{
    /**
     * 检测到的威胁列表
     */
    protected array $threats;

    public function __construct(array $threats = [])
    {
        $this->threats = $threats;
    }

    /**
     * 是否安全
     */
    public function isSafe(): bool
    {
        return empty($this->threats);
    }

    /**
     * 是否有威胁
     */
    public function hasThreats(): bool
    {
        return ! empty($this->threats);
    }

    /**
     * 获取威胁列表
     */
    public function getThreats(): array
    {
        return $this->threats;
    }

    /**
     * 获取威胁数量
     */
    public function getThreatCount(): int
    {
        return count($this->threats);
    }

    /**
     * 获取最高严重级别
     */
    public function getHighestSeverity(): ?string
    {
        if (empty($this->threats)) {
            return null;
        }

        $severities = array_column($this->threats, 'severity');

        if (in_array('critical', $severities)) {
            return 'critical';
        }
        if (in_array('high', $severities)) {
            return 'high';
        }
        if (in_array('medium', $severities)) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * 转换为数组
     */
    public function toArray(): array
    {
        return [
            'safe'             => $this->isSafe(),
            'threat_count'     => $this->getThreatCount(),
            'highest_severity' => $this->getHighestSeverity(),
            'threats'          => $this->threats,
        ];
    }
}
