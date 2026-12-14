<?php

namespace Beike\Ai\Services\Logging;

use Illuminate\Support\Facades\Log;

/**
 * AI 结构化日志记录器
 * 替代原有的 StructuredAiLogger，使用 Laravel Log 门面
 */
class StructuredAiLogger
{
    protected string $context = 'ai';

    protected array $traceData = [];

    public function __construct(string $context = 'ai')
    {
        $this->context = $context;
    }

    public function startTrace(array $data): void
    {
        $this->traceData = $data;
        Log::channel('single')->info("[{$this->context}] Trace started", $data);
    }

    public function logError(string $message, ?\Throwable $e = null): void
    {
        Log::channel('single')->error("[{$this->context}] {$message}", [
            'error' => $e?->getMessage(),
            'trace' => $e?->getTraceAsString(),
        ]);
    }

    public function logInfo(string $message, array $data = []): void
    {
        Log::channel('single')->info("[{$this->context}] {$message}", $data);
    }

    public function logWarning(string $message, array $data = []): void
    {
        Log::channel('single')->warning("[{$this->context}] {$message}", $data);
    }

    public function logDebug(string $message, array $data = []): void
    {
        Log::channel('single')->debug("[{$this->context}] {$message}", $data);
    }

    public function endTrace(array $result = []): void
    {
        Log::channel('single')->info("[{$this->context}] Trace ended", array_merge($this->traceData, $result));
        $this->traceData = [];
    }
}
