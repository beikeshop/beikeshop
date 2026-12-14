<?php

namespace Beike\Ai\Services\Memory;

use Beike\Ai\Services\AiExtensionService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

/**
 * 上下文窗口管理器
 */
class ContextWindowManager
{
    /**
     * 最大 token 数
     */
    protected int $maxTokens;

    /**
     * Token 计数器
     */
    protected TokenCounter $tokenCounter;

    /**
     * AI 扩展服务（用于 LLM 调用）
     */
    protected ?AiExtensionService $extensionService;

    /**
     * HTTP 客户端
     */
    protected ?Client $httpClient;

    public function __construct(
        ?array $config = null,
        ?AiExtensionService $extensionService = null,
        ?Client $httpClient = null
    ) {
        $this->maxTokens = $config['max_tokens']
            ?? config('ai.context_window.max_tokens', 4096);
        $this->tokenCounter     = new TokenCounter;
        $this->extensionService = $extensionService;
        $this->httpClient       = $httpClient;
    }

    /**
     * 计算 token 数
     */
    public function countTokens(string $text): int
    {
        return $this->tokenCounter->count($text);
    }

    /**
     * 估算上下文大小
     */
    public function estimateSize(array $messages): int
    {
        $total = 0;
        foreach ($messages as $message) {
            $content = $message['content'] ?? '';
            $total += $this->countTokens($content);
        }

        return $total;
    }

    /**
     * 裁剪上下文
     */
    public function pruneContext(array $messages, int $reserveTokens = 500): array
    {
        $currentSize = $this->estimateSize($messages);
        $targetSize  = $this->maxTokens - $reserveTokens;

        if ($currentSize <= $targetSize) {
            return $messages;
        }

        // 尝试用 LLM 压缩旧消息
        $summaryMessage = $this->summarizeOldMessages($messages, $targetSize);
        if ($summaryMessage !== null) {
            return $summaryMessage;
        }

        // 降级：保留系统消息 + 从中间裁剪旧消息（保持时序）
        $messages = $this->pruneByChronologicalOrder($messages, $targetSize);

        return $messages;
    }

    /**
     * 按时间顺序裁剪：保留系统消息在最前，从中间移除旧消息，保留最近的消息
     */
    protected function pruneByChronologicalOrder(array $messages, int $targetSize): array
    {
        $systemMessages    = array_values(array_filter($messages, fn ($m) => ($m['role'] ?? '') === 'system'));
        $nonSystemMessages = array_values(array_filter($messages, fn ($m) => ($m['role'] ?? '') !== 'system'));

        $systemSize      = $this->estimateSize($systemMessages);
        $remainingBudget = max(0, $targetSize - $systemSize);

        // 从最旧的消息开始裁剪，保留最近的
        $kept = [];
        $size = 0;

        foreach (array_reverse($nonSystemMessages) as $message) {
            $messageSize = $this->countTokens($message['content'] ?? '');
            if ($size + $messageSize <= $remainingBudget) {
                array_unshift($kept, $message);
                $size += $messageSize;
            }
        }

        return array_merge($systemMessages, $kept);
    }

    /**
     * 尝试用 LLM 压缩旧消息
     *
     * 保留最后 5 条消息，将其余旧消息摘要化
     */
    protected function summarizeOldMessages(array $messages, int $targetSize): ?array
    {
        $keepCount = 5;

        if (count($messages) <= $keepCount) {
            return null;
        }

        $oldMessages  = array_slice($messages, 0, -$keepCount);
        $keepMessages = array_slice($messages, -$keepCount);

        // 检查旧消息的 token 量
        $oldSize = $this->estimateSize($oldMessages);
        if ($oldSize <= 0) {
            return null;
        }

        $summaryText = $this->summarizeContext($oldMessages);

        $summaryMessage = [
            'role'       => 'system',
            'content'    => "[历史对话摘要]\n{$summaryText}",
            'importance' => 8.0,
        ];

        $summarySize = $this->countTokens($summaryText);

        // 计算压缩后的总大小
        $newTotal = $summarySize + $this->estimateSize($keepMessages);
        if ($newTotal <= $targetSize) {
            return array_merge([$summaryMessage], $keepMessages);
        }

        // 压缩后仍超限，返回 null 让调用方用时序裁剪降级
        return null;
    }

    /**
     * 通过 LLM 压缩上下文
     *
     * 将旧消息内容发送给 LLM 生成摘要
     */
    public function summarizeContext(array $messages): string
    {
        $text = $this->joinMessagesText($messages);

        if (empty($text)) {
            return '';
        }

        // 尝试用 LLM 生成摘要
        $summary = $this->summarizeViaLLM($text);

        // LLM 失败时降级为截断
        if (empty($summary)) {
            return mb_substr($text, 0, 500);
        }

        return $summary;
    }

    /**
     * 将消息数组拼接为纯文本
     */
    protected function joinMessagesText(array $messages): string
    {
        $parts = [];
        foreach ($messages as $message) {
            $role    = $message['role']       ?? 'unknown';
            $content = $message['content']    ?? '';
            $parts[] = "{$role}: {$content}";
        }

        return implode("\n---\n", $parts);
    }

    /**
     * 调用 LLM 生成摘要
     */
    protected function summarizeViaLLM(string $text): string
    {
        try {
            $ollamaUrl = config('ai.providers.ollama.url', config('ai.ollama.base_url', 'http://localhost:11434'));
            $model     = config('ai.providers.ollama.model', config('ai.ollama.model', ''));

            $client = $this->httpClient ?? new Client(['timeout' => 60]);

            $response = $client->post("{$ollamaUrl}/api/generate", [
                'json' => [
                    'model'  => $model,
                    'prompt' => "Please summarize the following conversation history concisely, preserving key information, decisions, and context. Output only the summary in Chinese:\n\n{$text}",
                    'stream' => false,
                ],
            ]);

            $body = json_decode((string) $response->getBody(), true);

            if (isset($body['response']) && ! empty($body['response'])) {
                return $body['response'];
            }

            return '';
        } catch (GuzzleException|\Throwable $e) {
            Log::warning('ContextWindowManager: LLM summarization failed, falling back to truncation', [
                'error' => $e->getMessage(),
            ]);

            return '';
        }
    }

    /**
     * 检查是否需要裁剪
     */
    public function needsPruning(array $messages): bool
    {
        return $this->estimateSize($messages) > $this->maxTokens;
    }

    /**
     * 获取剩余空间
     */
    public function getRemainingSpace(array $messages): int
    {
        return $this->maxTokens - $this->estimateSize($messages);
    }
}
