<?php

namespace Beike\Ai\Services\Intent;

use Beike\Ai\Services\AiCacheService;
use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\AiProviderService;
use Illuminate\Support\Facades\Log;

class LlmIntentClassifier extends IntentClassifier
{
    protected AiCacheService $cache;

    public function __construct(
        AiExtensionService $extension,
        AiProviderService $provider,
        AiCacheService $cache
    ) {
        parent::__construct($extension, $provider);
        $this->cache = $cache;
    }

    public function classify(string $userInput, array $context = []): IntentResult
    {
        // 生成缓存 key
        $cacheKey = $this->buildCacheKey($userInput, $context);

        // 尝试从缓存获取
        $cached = $this->cache->get($cacheKey);
        if ($cached !== null) {
            return new IntentResult(
                intent: $cached['intent'] ?? 'unknown',
                confidence: (float) ($cached['confidence'] ?? 0.0),
                parameters: $cached['parameters'] ?? [],
                reasoning: $cached['reasoning']   ?? 'cached',
                toolName: $cached['tool_name']    ?? null,
            );
        }

        try {
            if (! method_exists($this->provider, 'chat')) {
                return $this->fallbackResult($userInput, $context);
            }

            // 构建消息：system + 对话历史 + 当前用户输入
            $messages = [
                ['role' => 'system', 'content' => $this->getSystemPrompt($context)],
            ];

            // 包含最近对话历史用于上下文（最多 4 条）
            $history         = $context['history'] ?? [];
            $historyMessages = array_slice($history, -4);
            foreach ($historyMessages as $msg) {
                $role    = $msg['role']       ?? 'user';
                $content = $msg['content'] ?? '';
                if (in_array($role, ['user', 'assistant'], true) && $content !== '') {
                    $messages[] = ['role' => $role, 'content' => $content];
                }
            }

            $messages[] = ['role' => 'user', 'content' => $userInput];

            $response = $this->provider->chat([
                'messages'    => $messages,
                'temperature' => 0.1,
            ]);

            $content = $response['choices'][0]['message']['content'] ?? '';
            $parsed  = $this->parseResponse($content);

            $result = new IntentResult(
                intent: $parsed['intent'] ?? 'unknown',
                confidence: (float) ($parsed['confidence'] ?? 0.0),
                parameters: $parsed['parameters'] ?? [],
                reasoning: $parsed['reasoning']   ?? '',
                toolName: $parsed['tool_name']    ?? null,
            );

            // 缓存结果（使用配置中的 TTL）
            $cacheTtl = (int) config('ai.intent.cache_ttl', 300);
            $this->cache->set($cacheKey, $result->toArray(), $cacheTtl);

            return $result;
        } catch (\Throwable $e) {
            Log::error('Intent classification failed', [
                'error' => $e->getMessage(),
                'input' => $userInput,
            ]);

            return $this->fallbackResult($userInput, $context);
        }
    }

    protected function fallbackResult(string $userInput, array $context = []): IntentResult
    {
        $text    = mb_strtolower(trim($userInput));
        $scene   = $context['scene']     ?? '';
        $history = $context['history'] ?? [];

        // 按场景过滤可用工具名称
        if ($scene !== '' && method_exists($this->extension, 'getToolsForAgent')) {
            $sceneTools = $this->extension->getToolsForAgent($scene);
            $toolNames  = array_map(fn ($tool) => (string) ($tool['name'] ?? ''), $sceneTools);
        } else {
            $tools     = $this->extension->getRegisteredTools();
            $toolNames = array_map(fn ($tool) => (string) ($tool['name'] ?? ''), $tools);
        }

        // === 第1步：检查对话历史上下文 ===
        $lastAssistantMsg = '';
        $lastTwoUserMsgs  = [];
        foreach (array_reverse($history) as $msg) {
            $role    = $msg['role']       ?? '';
            $content = $msg['content'] ?? '';
            if ($role === 'assistant' && $lastAssistantMsg === '') {
                $lastAssistantMsg = mb_strtolower($content);
            }
            if ($role === 'user') {
                $lastTwoUserMsgs[] = mb_strtolower($content);
                if (count($lastTwoUserMsgs) >= 2) {
                    break;
                }
            }
        }

        // 检查历史中是否有上一轮确认的意图
        $historyIntent = null;
        if ($lastAssistantMsg !== '') {
            // 上一轮 AI 提到 customer_create / refund_process → 延续意图
            if (str_contains($lastAssistantMsg, 'customer_create') || str_contains($lastAssistantMsg, 'customercreatetool')) {
                $historyIntent = 'customer_create';
            } elseif (str_contains($lastAssistantMsg, 'refund_process') || str_contains($lastAssistantMsg, 'refundprocesstool')) {
                $historyIntent = 'refund_process';
            } elseif (str_contains($lastAssistantMsg, 'product_create') || str_contains($lastAssistantMsg, 'productcreatetool')) {
                $historyIntent = 'product_create';
            } elseif (str_contains($lastAssistantMsg, 'product_update') || str_contains($lastAssistantMsg, 'productupdatetool')) {
                $historyIntent = 'product_update';
            } elseif (str_contains($lastAssistantMsg, 'customer_update') || str_contains($lastAssistantMsg, 'customerupdatetool')) {
                $historyIntent = 'customer_update';
            }
        }

        // 如果当前输入看起来是补充参数（键值对形式），则延续历史意图
        if ($historyIntent !== null && (str_contains($text, '：') || str_contains($text, ':') || str_contains($text, '名称'))) {
            if (in_array($historyIntent, $toolNames, true)) {
                return new IntentResult(
                    intent: $historyIntent,
                    confidence: 0.85,
                    parameters: [],
                    reasoning: 'fallback_history_continuation',
                    toolName: $historyIntent,
                );
            }
        }

        // === 第2步：纯数字处理 ===
        $pureDigits = preg_match('/^\d+$/', trim($userInput)) ? trim($userInput) : null;
        if ($pureDigits !== null) {
            if ($scene === 'customer-insight' && in_array('customer_query', $toolNames, true)) {
                return new IntentResult(
                    intent: 'customer_query',
                    confidence: 0.90,
                    parameters: ['customer_id' => (int) $pureDigits],
                    reasoning: 'fallback_pure_number_as_customer_id',
                    toolName: 'customer_query',
                );
            }
            if (in_array('product_detail', $toolNames, true)) {
                return new IntentResult(
                    intent: 'product_detail',
                    confidence: 0.90,
                    parameters: ['product_id' => (int) $pureDigits],
                    reasoning: 'fallback_pure_number_as_product_id',
                    toolName: 'product_detail',
                );
            }
        }

        // === 第3步：关键词匹配 ===
        $toolName = null;
        if (str_contains($text, '新增') || str_contains($text, '创建') || str_contains($text, '上架')) {
            if (in_array('customer_create', $toolNames, true) && $scene === 'customer-insight') {
                $toolName = 'customer_create';
            } elseif (in_array('product_create', $toolNames, true) && in_array($scene, ['admin', 'product-catalog', ''], true)) {
                $toolName = 'product_create';
            } elseif (in_array('product_create', $toolNames, true)) {
                $toolName = 'product_create';
            }
        } elseif (str_contains($text, '退款') || str_contains($text, '退货') || str_contains($text, '售后')) {
            if (in_array('refund_process', $toolNames, true) && $scene === 'customer-insight') {
                $toolName = 'refund_process';
            }
        } elseif ((str_contains($text, '更新') || str_contains($text, '修改') || str_contains($text, '编辑')) && in_array('product_update', $toolNames, true)) {
            $toolName = 'product_update';
        } elseif ((str_contains($text, '删除') || str_contains($text, '下架')) && in_array('product_delete', $toolNames, true)) {
            $toolName = 'product_delete';
        }

        if ($toolName !== null) {
            return new IntentResult(
                intent: $toolName,
                confidence: 0.90,
                parameters: [],
                reasoning: 'fallback_rule',
                toolName: $toolName,
            );
        }

        return new IntentResult(
            intent: 'unknown',
            confidence: 0.0,
            parameters: [],
            reasoning: 'fallback_unknown',
        );
    }

    /**
     * 构建缓存 key
     */
    protected function buildCacheKey(string $userInput, array $context): string
    {
        $data = [
            'input'   => $userInput,
            'history' => $context['history'] ?? [],
        ];

        return 'intent_classify.' . md5(json_encode($data));
    }

    protected function parseResponse(string $content): array
    {
        $content = trim($content);

        // 提取 JSON 对象（处理可能的 markdown 代码块包裹）
        if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/s', $content, $matches)) {
            $content = $matches[1];
        } elseif (preg_match('/(\{.*\})/s', $content, $matches)) {
            $content = $matches[1];
        }

        // 解析 JSON
        $decoded = json_decode($content, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $decoded;
        }

        // JSON 解析失败，记录错误并返回默认值
        Log::warning('Intent classification JSON parse failed', [
            'content' => substr($content, 0, 200),
            'error'   => json_last_error_msg(),
        ]);

        return [];
    }
}
