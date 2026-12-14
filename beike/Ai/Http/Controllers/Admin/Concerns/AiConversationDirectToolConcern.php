<?php

namespace Beike\Ai\Http\Controllers\Admin\Concerns;

use App\AgentConversation;
use App\AgentConversationMessage;
use Beike\Ai\Services\Intent\IntentResult;
use Beike\Ai\Services\Router\ToolRouter;
use Beike\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Agent;
use Symfony\Component\HttpFoundation\Response;

/**
 * 直连工具会话处理 Concern。
 *
 * 职责：
 * - 在工具直连场景下确保 conversation 可用。
 * - 将用户与助手消息落库，保持会话时间线完整。
 */
trait AiConversationDirectToolConcern
{
    /**
     * 高置信度工具意图 → 直连 ToolRouter（SSE 或 JSON）。
     *
     * 未命中直连条件时返回 null，由调用方继续 Agent / 分类器流程。
     */
    private function buildDirectToolRouteResponse(
        IntentResult $intentResult,
        ?string $conversationId,
        ?AdminUser $adminUser,
        array $validated,
        bool $asStream
    ): Response|JsonResponse|null {
        if (! $intentResult->isHighConfidence() || ! $intentResult->toolName) {
            return null;
        }

        $userMessage = (string) ($validated['message'] ?? '');

        if ($this->shouldBlockDetailQueryForMissingProductId($intentResult, $userMessage)) {
            $text           = '我已识别到您在查询商品详情/字段信息，但缺少商品ID。请直接提供商品ID，例如：58商品详情。';
            $conversationId = $this->storeDirectToolMessages(
                $conversationId,
                $adminUser,
                $validated['scene'] ?? 'admin',
                $userMessage,
                $text,
                null
            ) ?? $conversationId;

            if ($asStream) {
                return response()->stream(function () use ($conversationId, $text) {
                    yield 'data: ' . json_encode([
                        'type'            => 'complete',
                        'conversation_id' => $conversationId,
                        'text'            => $text,
                        'content'         => $text,
                        'message_content' => $this->buildMissingProductIdBlockContent($text),
                        'meta'            => [
                            'source' => 'intent_guard',
                        ],
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                    yield "data: [DONE]\n\n";
                }, 200, ['Content-Type' => 'text/event-stream']);
            }

            return response()->json([
                'success'         => false,
                'type'            => 'validation',
                'message'         => $text,
                'content'         => $text,
                'message_content' => $this->buildMissingProductIdBlockContent($text),
                'conversation_id' => $conversationId,
                'meta'            => ['source' => 'intent_guard'],
            ], 422);
        }

        $toolRouter    = app(ToolRouter::class);
        $result        = $toolRouter->route($intentResult);
        $assistantText = (string) ($result['message'] ?? '');
        if ($assistantText === '' && isset($result['error']) && is_string($result['error']) && $result['error'] !== '') {
            $assistantText = $result['error'];
        }

        $mc = $this->messageContentFromToolRouterResult($result);
        if (($result['success'] ?? false) === true) {
            if ($assistantText === '' && is_array($mc) && ($mc['content'] ?? null) !== null && $mc['content'] !== '') {
                $assistantText = $this->resolveDirectToolAssistantText(
                    $mc,
                    is_string($mc['meta']['summary'] ?? '') && $mc['meta']['summary'] !== ''
                        ? $mc['meta']['summary']
                        : (is_string($mc['meta']['tool'] ?? '') ? $mc['meta']['tool'] : '查询完成')
                );
            }
        } elseif ($assistantText === '') {
            $assistantText = is_string($mc['content'] ?? null) ? (string) $mc['content'] : '';
        }

        $presentationContent = ($result['success'] ?? false) === true
            ? ($result['data'] ?? $result)
            : $assistantText;

        $conversationId = $this->storeDirectToolMessages(
            $conversationId,
            $adminUser,
            $validated['scene'] ?? 'admin',
            $userMessage,
            $assistantText,
            $result,
            $mc
        ) ?? $conversationId;

        if ($asStream) {
            return response()->stream(function () use ($result, $intentResult, $conversationId, $assistantText, $mc, $presentationContent) {
                yield 'data: ' . json_encode([
                    'type'            => 'tool_result',
                    'intent'          => $intentResult->intent,
                    'tool'            => $intentResult->toolName,
                    'result'          => $result,
                    'content'         => $presentationContent,
                    'message_content' => $mc,
                    'meta'            => [
                        'intent' => $intentResult->intent,
                        'tool'   => $intentResult->toolName,
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                $completeText = $this->resolveDirectToolAssistantText($mc, $assistantText);
                yield 'data: ' . json_encode([
                    'type'            => 'complete',
                    'conversation_id' => $conversationId,
                    'text'            => $completeText,
                    'content'         => $completeText,
                    'message_content' => $this->isPreRenderedHtmlMessageContent($mc)
                        ? $mc
                        : $this->buildMessageContent(type: 'text', content: $completeText, meta: ['source' => 'intent_router']),
                    'meta' => [
                        'source' => 'intent_router',
                    ],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                yield "data: [DONE]\n\n";
            }, 200, ['Content-Type' => 'text/event-stream']);
        }

        return response()->json([
            'success'         => $result['success'] ?? false,
            'type'            => 'tool_result',
            'data'            => $result['data']    ?? null,
            'message'         => $result['message'] ?? $result['error'] ?? null,
            'content'         => $presentationContent,
            'message_content' => $mc,
            'conversation_id' => $conversationId,
            'meta'            => [
                'intent' => $intentResult->intent,
                'tool'   => $intentResult->toolName,
            ],
        ]);
    }

    /**
     * 为直连工具调用确保存在可写入的 conversation_id。
     */
    private function ensureConversationForDirectTool(array $validated, ?AdminUser $adminUser, Agent $agent): ?string
    {
        if (! $adminUser) {
            return null;
        }

        $scene    = (string) ($validated['scene'] ?? 'admin');
        $forceNew = (bool) ($validated['force_new'] ?? false);

        if (! $forceNew) {
            $conversationId = $this->resolveConversationIdForScene(
                $validated['conversation_id'] ?? null,
                $scene,
                $adminUser
            );
            if ($conversationId !== null && $conversationId !== '') {
                return $conversationId;
            }

            $currentConversationId = trim((string) ($agent->currentConversation() ?? ''));
            if (
                $currentConversationId !== ''
                && $this->conversationMatchesScene($currentConversationId, $scene, $adminUser)
            ) {
                return $currentConversationId;
            }

            $sceneConversationId = $this->latestConversationIdForScene($adminUser, $scene);
            if (
                $sceneConversationId !== null
                && $this->conversationMatchesScene($sceneConversationId, $scene, $adminUser)
            ) {
                $agent->continue($sceneConversationId, $adminUser);

                return $sceneConversationId;
            }
        }

        $agent->forUser($adminUser);

        $createdConversationId = trim((string) ($agent->currentConversation() ?? ''));
        if ($createdConversationId !== '') {
            return $createdConversationId;
        }

        // 直连工具路径不会走 Agent stream，RememberConversation  middleware 不会创建会话
        return $this->bootstrapConversationForDirectTool(
            $agent,
            $adminUser,
            $scene,
            (string) ($validated['message'] ?? '')
        );
    }

    /**
     * 为直连工具预创建会话（forUser 仅设置 participant，不会生成 conversation_id）。
     */
    private function bootstrapConversationForDirectTool(
        Agent $agent,
        AdminUser $adminUser,
        string $scene,
        string $userMessage
    ): string {
        $conversationId = (string) Str::uuid7();

        $this->upsertConversation($conversationId, $adminUser, $scene, $userMessage);
        $agent->continue($conversationId, $adminUser);

        return $conversationId;
    }

    /**
     * 确保存在可写入消息的 conversation_id；无效或缺失时创建新会话。
     */
    protected function ensureConversationIdForPersistence(
        ?string $conversationId,
        AdminUser $adminUser,
        string $scene,
        string $titleSeed = ''
    ): string {
        $conversationId = is_string($conversationId) ? trim($conversationId) : '';
        if ($conversationId !== '' && $this->conversationMatchesScene($conversationId, $scene, $adminUser)) {
            return $conversationId;
        }

        $newConversationId = (string) Str::uuid7();
        $this->upsertConversation($newConversationId, $adminUser, $scene, $titleSeed);

        return $newConversationId;
    }

    /**
     * 持久化直连工具调用的 user/assistant 消息。
     *
     * @param array|null $messageContent 结构化 message_content，存入 meta 供前端恢复用
     *
     * @return string|null 实际写入的 conversation_id
     */
    private function storeDirectToolMessages(
        ?string $conversationId,
        ?AdminUser $adminUser,
        string $scene,
        string $userMessage,
        string $assistantMessage,
        ?array $toolResult,
        ?array $messageContent = null
    ): ?string {
        if (! $adminUser) {
            return null;
        }

        $conversationId = $this->ensureConversationIdForPersistence(
            $conversationId,
            $adminUser,
            $scene,
            $userMessage !== '' ? $userMessage : $assistantMessage
        );

        $this->upsertConversation($conversationId, $adminUser, $scene, $userMessage);

        AgentConversationMessage::query()->create([
            'id'              => (string) Str::uuid7(),
            'conversation_id' => $conversationId,
            'user_id'         => (int) $adminUser->id,
            'agent'           => $scene,
            'role'            => 'user',
            'content'         => $userMessage,
            'attachments'     => [],
            'tool_calls'      => [],
            'tool_results'    => [],
            'usage'           => [],
            'meta'            => ['source' => 'direct_tool_router'],
        ]);

        $assistantToolResults = [];
        if (is_array($toolResult)) {
            $assistantToolResults[] = [
                'tool'   => 'intent_router',
                'result' => json_encode($toolResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ];
        }

        $meta = ['source' => 'direct_tool_router'];
        if (is_array($messageContent)) {
            $meta['message_content'] = $messageContent;
        }

        AgentConversationMessage::query()->create([
            'id'              => (string) Str::uuid7(),
            'conversation_id' => $conversationId,
            'user_id'         => (int) $adminUser->id,
            'agent'           => $scene,
            'role'            => 'assistant',
            'content'         => $assistantMessage,
            'attachments'     => [],
            'tool_calls'      => [],
            'tool_results'    => $assistantToolResults,
            'usage'           => [],
            'meta'            => $meta,
        ]);

        AgentConversation::query()
            ->where('id', $conversationId)
            ->update(['updated_at' => now()]);

        return $conversationId;
    }

    /**
     * 落库一条 user + assistant 消息对（系统提示、取消、安全拦截等）。
     *
     * @return string|null 实际写入的 conversation_id
     */
    protected function persistChatExchange(
        AdminUser $adminUser,
        array $validated,
        string $userMessage,
        string $assistantMessage,
        array $assistantMeta = [],
        ?array $messageContent = null,
        bool $persistUserMessage = true
    ): ?string {
        $scene     = (string) ($validated['scene'] ?? 'admin');
        $titleSeed = trim($userMessage) !== '' ? trim($userMessage) : $assistantMessage;

        $conversationId = $this->ensureConversationIdForPersistence(
            $validated['conversation_id'] ?? null,
            $adminUser,
            $scene,
            $titleSeed
        );

        $this->upsertConversation($conversationId, $adminUser, $scene, $titleSeed);

        if ($persistUserMessage && trim($userMessage) !== '') {
            AgentConversationMessage::query()->create([
                'id'              => (string) Str::uuid7(),
                'conversation_id' => $conversationId,
                'user_id'         => (int) $adminUser->id,
                'agent'           => $scene,
                'role'            => 'user',
                'content'         => trim($userMessage),
                'attachments'     => [],
                'tool_calls'      => [],
                'tool_results'    => [],
                'usage'           => [],
                'meta'            => ['source' => 'chat_user_message'],
            ]);
        }

        $meta = $assistantMeta;
        if (is_array($messageContent)) {
            $meta['message_content'] = $messageContent;
        }

        AgentConversationMessage::query()->create([
            'id'              => (string) Str::uuid7(),
            'conversation_id' => $conversationId,
            'user_id'         => (int) $adminUser->id,
            'agent'           => $scene,
            'role'            => 'assistant',
            'content'         => $assistantMessage,
            'attachments'     => [],
            'tool_calls'      => [],
            'tool_results'    => [],
            'usage'           => [],
            'meta'            => $meta,
        ]);

        AgentConversation::query()
            ->where('id', $conversationId)
            ->update(['updated_at' => now()]);

        return $conversationId;
    }

    /**
     * 会话不存在时创建，存在时校正 scene。
     */
    private function upsertConversation(string $conversationId, AdminUser $adminUser, string $scene, string $userMessage): void
    {
        $conversation = AgentConversation::query()->where('id', $conversationId)->first();
        if ($conversation) {
            $storedScene = trim((string) ($conversation->scene ?? ''));
            if ($storedScene === '') {
                $conversation->scene = $scene;
                $conversation->save();
            } elseif ($storedScene !== $scene) {
                Log::warning('Direct tool conversation scene mismatch', [
                    'conversation_id' => $conversationId,
                    'stored_scene'    => $storedScene,
                    'expected_scene'  => $scene,
                ]);
            }

            return;
        }

        $title = mb_substr(trim($userMessage), 0, 100);
        if ($title === '') {
            $title = '未命名对话';
        }

        AgentConversation::query()->create([
            'id'      => $conversationId,
            'user_id' => (int) $adminUser->id,
            'title'   => $title,
            'scene'   => $scene,
        ]);
    }

    /**
     * 人在闭环 / 确认写入后落库 user + assistant 消息，并标记对应 selection_helper 卡片已处理。
     *
     * @return string|null 实际写入的 conversation_id，供响应回传前端
     */
    private function persistConfirmationResultMessage(
        AdminUser $adminUser,
        array $validated,
        array $pending,
        array $decoded,
        array $messageContent,
        string $summary
    ): ?string {
        $scene     = (string) ($validated['scene'] ?? 'admin');
        $success   = (bool) ($decoded['success'] ?? false);
        $titleSeed = trim((string) ($validated['message'] ?? ''));
        if ($titleSeed === '') {
            $titleSeed = $summary;
        }

        $conversationId = $this->ensureConversationIdForPersistence(
            $validated['conversation_id'] ?? null,
            $adminUser,
            $scene,
            $titleSeed
        );

        $this->upsertConversation($conversationId, $adminUser, $scene, $titleSeed);

        $userMessage = $this->resolveConfirmationUserMessage($validated);
        if ($userMessage !== '') {
            AgentConversationMessage::query()->create([
                'id'              => (string) Str::uuid7(),
                'conversation_id' => $conversationId,
                'user_id'         => (int) $adminUser->id,
                'agent'           => $scene,
                'role'            => 'user',
                'content'         => $userMessage,
                'attachments'     => [],
                'tool_calls'      => [],
                'tool_results'    => [],
                'usage'           => [],
                'meta'            => ['source' => 'confirmation_user_action'],
            ]);
        }

        $meta = [
            'source'          => $success ? 'confirmation_result' : 'confirmation_result_failed',
            'message_content' => $messageContent,
        ];

        $toolResults = [];
        $encoded     = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_string($encoded) && $encoded !== '') {
            $toolResults[] = [
                'tool'   => (string) ($pending['tool_name'] ?? 'confirmation'),
                'result' => $encoded,
            ];
        }

        AgentConversationMessage::query()->create([
            'id'              => (string) Str::uuid7(),
            'conversation_id' => $conversationId,
            'user_id'         => (int) $adminUser->id,
            'agent'           => $scene,
            'role'            => 'assistant',
            'content'         => $summary,
            'attachments'     => [],
            'tool_calls'      => [],
            'tool_results'    => $toolResults,
            'usage'           => [],
            'meta'            => $meta,
        ]);

        if ($success) {
            $this->markHumanInLoopSelectionMessagesResolved($conversationId, $pending);
        }

        AgentConversation::query()
            ->where('id', $conversationId)
            ->update(['updated_at' => now()]);

        return $conversationId;
    }

    /**
     * 将同会话内匹配的 selection_helper 消息标记为已处理。
     */
    private function markHumanInLoopSelectionMessagesResolved(
        string $conversationId,
        array $pending,
        string $status = 'confirmed'
    ): void {
        $productId = (int) ($pending['arguments']['product_id'] ?? 0);
        $toolName  = trim((string) ($pending['tool_name'] ?? ''));

        $this->markHumanInLoopSelectionMessagesResolvedByToolContext($conversationId, $productId, $toolName, $status);
    }

    private function markHumanInLoopSelectionMessagesResolvedByToolContext(
        string $conversationId,
        int $productId,
        string $toolName,
        string $status = 'confirmed'
    ): void {
        if ($conversationId === '') {
            return;
        }

        $messages = AgentConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('role', 'assistant')
            ->orderByDesc('created_at')
            ->get();

        foreach ($messages as $message) {
            if (! $this->dbMessageHasSelectionHelper($message)) {
                continue;
            }

            if (! $this->dbSelectionHelperMatchesPending($message, $productId, $toolName)) {
                continue;
            }

            $meta = is_array($message->meta) ? $message->meta : [];
            if (($meta['human_in_loop_resolved'] ?? '') !== '') {
                break;
            }

            $meta['human_in_loop_resolved'] = $status;
            $message->meta                  = $meta;
            $message->save();

            break;
        }
    }

    private function dbMessageHasSelectionHelper(AgentConversationMessage $message): bool
    {
        if (! is_array($message->tool_results) || $message->tool_results === []) {
            return false;
        }

        foreach ($message->tool_results as $toolResult) {
            $result = $toolResult['result'] ?? null;
            if (! is_string($result)) {
                continue;
            }

            $decoded = json_decode($result, true);
            if (! is_array($decoded)) {
                continue;
            }

            $data = $decoded['data'] ?? null;
            if (is_array($data) && isset($data['selection_helper']) && is_array($data['selection_helper'])) {
                return true;
            }
        }

        return false;
    }

    private function dbSelectionHelperMatchesPending(
        AgentConversationMessage $message,
        int $productId,
        string $toolName
    ): bool {
        foreach ($message->tool_results as $toolResult) {
            $result = $toolResult['result'] ?? null;
            if (! is_string($result)) {
                continue;
            }

            $decoded = json_decode($result, true);
            if (! is_array($decoded)) {
                continue;
            }

            $data = $decoded['data'] ?? null;
            if (! is_array($data) || ! isset($data['selection_helper']) || ! is_array($data['selection_helper'])) {
                continue;
            }

            $helper          = $data['selection_helper'];
            $writeTool       = trim((string) ($helper['write_tool'] ?? ''));
            $writeArgs       = is_array($helper['write_arguments'] ?? null) ? $helper['write_arguments'] : [];
            $helperProductId = (int) ($writeArgs['product_id'] ?? ($data['product_id'] ?? 0));

            if ($toolName !== '' && $writeTool !== '' && $writeTool !== $toolName) {
                continue;
            }

            if ($productId > 0 && $helperProductId > 0 && $helperProductId !== $productId) {
                continue;
            }

            return true;
        }

        return false;
    }
}
