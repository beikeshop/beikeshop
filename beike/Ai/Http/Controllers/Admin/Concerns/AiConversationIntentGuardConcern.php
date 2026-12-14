<?php

namespace Beike\Ai\Http\Controllers\Admin\Concerns;

use Beike\Ai\Services\Intent\IntentGuardService;
use Beike\Ai\Services\Intent\IntentResult;

/**
 * 意图守卫 Concern（薄委托层）。
 *
 * 规则实现见 IntentGuardService；纯数字路由配置见 AiIntentGuardConfig。
 */
trait AiConversationIntentGuardConcern
{
    private function intentGuard(): IntentGuardService
    {
        return app(IntentGuardService::class);
    }

    private function sanitizeQueryResponseText(string $scene, string $userMessage, string $text): string
    {
        return $this->intentGuard()->sanitizeResponseText($scene, $userMessage, $text);
    }

    private function buildGuardOnlyIntentResult(string $message, array $history = []): IntentResult
    {
        $scene = (string) ($this->toolExecutionContext->get('scene') ?? '');

        return $this->intentGuard()->buildGuardOnlyIntentResult($message, $history, $scene);
    }

    private function applyIntentToolGuard(IntentResult $intentResult, string $message, array $history = []): IntentResult
    {
        $scene = (string) ($this->toolExecutionContext->get('scene') ?? '');

        return $this->intentGuard()->applyToolGuard($intentResult, $message, $history, $scene);
    }

    private function shouldBlockDetailQueryForMissingProductId(IntentResult $intentResult, string $userMessage = ''): bool
    {
        return $this->intentGuard()->shouldBlockDetailQueryForMissingProductId($intentResult, $userMessage);
    }

    /**
     * 构造“缺少商品 ID”提示的 blocks 消息结构。
     */
    private function buildMissingProductIdBlockContent(string $text): array
    {
        return $this->buildMessageContent(
            type: 'blocks',
            content: [
                'blocks' => [[
                    'type' => 'text',
                    'text' => $text,
                ]],
            ],
            meta: ['source' => 'intent_guard']
        );
    }
}
