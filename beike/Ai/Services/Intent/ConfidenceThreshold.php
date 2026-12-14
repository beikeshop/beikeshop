<?php

namespace Beike\Ai\Services\Intent;

class ConfidenceThreshold
{
    protected static ?array $config = null;

    public static function getHighThreshold(): float
    {
        return (float) (self::getConfig()['high'] ?? 0.85);
    }

    public static function getMediumThreshold(): float
    {
        return (float) (self::getConfig()['medium'] ?? 0.60);
    }

    public static function shouldExecute(float $confidence): bool
    {
        return $confidence >= self::getHighThreshold();
    }

    public static function shouldConfirm(float $confidence): bool
    {
        return $confidence >= self::getMediumThreshold() && $confidence < self::getHighThreshold();
    }

    public static function shouldAsk(float $confidence): bool
    {
        return $confidence < self::getMediumThreshold();
    }

    protected static function getConfig(): array
    {
        if (self::$config === null) {
            $defaults = [
                'high'   => 0.85,
                'medium' => 0.60,
            ];

            if (function_exists('app') && app()->bound('config')) {
                self::$config = config('ai.intent.confidence', $defaults);
            } else {
                self::$config = $defaults;
            }
        }

        return self::$config;
    }

    /**
     * 清除缓存的配置（用于测试）
     */
    public static function clearConfigCache(): void
    {
        self::$config = null;
    }
}
