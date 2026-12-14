<?php

namespace Beike\Ai\Http\Controllers\Admin\Concerns;

use App\AgentConversation;
use Illuminate\Support\Facades\Log;

/**
 * AI 场景 - 场景名称标准化。
 *
 * 前端 UI 场景键（如 'customers', 'orders', 'products'）
 * 与后端 Agent 场景名（如 'customer-insight', 'order-analysis', 'product-catalog'）不同。
 * 所有 Controller 入口处必须做标准化转换。
 */
trait AiConversationSceneConcern
{
    /**
     * UI 场景键 → Agent 场景名映射
     */
    private array $uiToAgentSceneMap = [
        'dashboard' => 'admin',
        'chat'      => 'admin',
        'orders'    => 'order-analysis',
        'customers' => 'customer-insight',
        'products'  => 'product-catalog',
    ];

    /**
     * 将 UI 场景键标准化为 Agent 场景名。
     * 如 'customers' → 'customer-insight'
     */
    protected function normalizeAgentScene(string $uiScene): string
    {
        return $this->uiToAgentSceneMap[$uiScene] ?? $uiScene;
    }

    /**
     * 反向映射：Agent 场景名 → UI 场景键
     */
    protected function getUiSceneKey(string $agentScene): string
    {
        $flipped = array_flip($this->uiToAgentSceneMap);

        return $flipped[$agentScene] ?? $agentScene;
    }

    /**
     * 校验 conversation 是否属于当前 Agent 场景（scene 为空视为未绑定，不匹配任何场景）。
     */
    protected function conversationMatchesScene(string $conversationId, string $agentScene, mixed $user): bool
    {
        $conversationId = trim($conversationId);
        if ($conversationId === '') {
            return false;
        }

        $query = AgentConversation::query()->where('id', $conversationId);
        if ($user !== null && is_object($user) && method_exists($user, 'getAuthIdentifier')) {
            $query->where('user_id', $user->getAuthIdentifier());
        }

        $conversation = $query->first();
        if (! $conversation) {
            return false;
        }

        $storedScene = trim((string) ($conversation->scene ?? ''));
        if ($storedScene === '') {
            return false;
        }

        return $storedScene === $agentScene;
    }

    /**
     * scene 不匹配时返回 null，由调用方新建会话。
     */
    protected function resolveConversationIdForScene(?string $conversationId, string $agentScene, mixed $user): ?string
    {
        $conversationId = is_string($conversationId) ? trim($conversationId) : '';
        if ($conversationId === '') {
            return null;
        }

        if ($this->conversationMatchesScene($conversationId, $agentScene, $user)) {
            return $conversationId;
        }

        Log::warning('Conversation scene mismatch, starting new conversation', [
            'conversation_id'  => $conversationId,
            'expected_scene'   => $agentScene,
            'user_id'          => is_object($user) && method_exists($user, 'getAuthIdentifier')
                ? $user->getAuthIdentifier()
                : null,
        ]);

        return null;
    }

    /**
     * 获取用户在指定场景下最近更新的会话 ID。
     */
    protected function latestConversationIdForScene(mixed $user, string $agentScene): ?string
    {
        if ($user === null || ! is_object($user) || ! method_exists($user, 'getAuthIdentifier')) {
            return null;
        }

        $userId = $user->getAuthIdentifier();
        if ($userId === null) {
            return null;
        }

        $conversation = AgentConversation::query()
            ->where('user_id', $userId)
            ->where('scene', $agentScene)
            ->orderByDesc('updated_at')
            ->first();

        return $conversation ? (string) $conversation->id : null;
    }

    /**
     * 判断历史消息是否属于指定 Agent 场景（message.agent 存的是 Agent 类名）。
     */
    protected function messageBelongsToScene(object $message, string $agentScene): bool
    {
        $messageAgent = trim((string) ($message->agent ?? ''));
        if ($messageAgent === '') {
            return true;
        }

        if ($messageAgent === $agentScene) {
            return true;
        }

        return $this->inferSceneFromAgent($messageAgent) === $agentScene;
    }

    /**
     * 校验会话是否可恢复到请求的 Agent 场景（兼容历史脏数据：scene 与首条 user 消息 agent 不一致）。
     */
    protected function conversationMatchesRequestedScene(
        AgentConversation $conversation,
        string $expectedScene,
        ?string $inferredSceneFromFirstUserMessage = null
    ): bool {
        $storedScene   = trim((string) ($conversation->scene ?? ''));
        $inferredScene = trim((string) ($inferredSceneFromFirstUserMessage ?? ''));

        if ($storedScene !== '' && $storedScene === $expectedScene) {
            return true;
        }

        return $inferredScene !== '' && $inferredScene === $expectedScene;
    }

    /**
     * 历史列表展示/路由用的场景（优先首条 user 消息的 agent，避免脏 scene 导致无法恢复）。
     */
    protected function resolveConversationListScene(AgentConversation $conversation, ?object $firstUserMessage): string
    {
        $fromMessage = $firstUserMessage
            ? $this->inferSceneFromAgent((string) ($firstUserMessage->agent ?? ''))
            : '';
        if ($fromMessage !== '' && $fromMessage !== 'chat') {
            return $fromMessage;
        }

        $storedScene = trim((string) ($conversation->scene ?? ''));

        return $storedScene !== '' ? $storedScene : 'admin';
    }
}
