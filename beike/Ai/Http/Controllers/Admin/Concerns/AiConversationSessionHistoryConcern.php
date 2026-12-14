<?php

namespace Beike\Ai\Http\Controllers\Admin\Concerns;

use App\AgentConversation;
use App\AgentConversationMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 会话与历史查询 Concern。
 *
 * 职责：
 * - 会话列表（全量/个人）与删除。
 * - 会话消息历史读取与摘要整理。
 */
trait AiConversationSessionHistoryConcern
{
    /**
     * 按 agent 场景读取会话。
     */
    public function getSessionsByAgent(Request $request): JsonResponse
    {
        $agent = $request->input('agent', 'admin');
        $user  = current_user();

        if (! $this->ai->hasAgent($agent)) {
            return $this->jsonError('INVALID_AGENT', '无效的 Agent 场景', 400);
        }

        $sessions = collect($this->sessionService->getUserSessions((string) ($user->id ?? 0)))
            ->filter(fn ($session) => $session->scene === $agent)
            ->values();

        return response()->json([
            'success' => true,
            'data'    => $sessions,
        ]);
    }

    /**
     * 会话列表（可按 scene 过滤，分页）。
     */
    public function listSessions(Request $request): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $page    = max((int) $request->input('page', 1), 1);
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $scene   = trim((string) $request->input('scene', ''));

        $query = AgentConversation::query()
            ->withCount('messages')
            ->orderByDesc('updated_at');

        if ($scene !== '') {
            $query->where('scene', $scene);
        }

        $conversations = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success'   => true,
            'data'      => collect($conversations->items())->map(fn (AgentConversation $conversation) => [
                'id'             => $conversation->id,
                'title'          => $conversation->title ?: '未命名对话',
                'scene'          => $conversation->scene ?: 'admin',
                'user_id'        => $conversation->user_id,
                'messages_count' => $conversation->messages_count ?? 0,
                'updated_at'     => (string) $conversation->updated_at,
            ])->values()->toArray(),
            'total'     => $conversations->total(),
            'page'      => $conversations->currentPage(),
            'per_page'  => $conversations->perPage(),
            'last_page' => $conversations->lastPage(),
        ]);
    }

    /**
     * 当前用户会话列表（分页）。
     */
    public function listOwnSessions(Request $request): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $page    = max((int) $request->input('page', 1), 1);
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $scene   = trim((string) $request->input('scene', ''));

        $query = AgentConversation::query()
            ->where('user_id', $user->id)
            ->withCount('messages')
            ->orderByDesc('updated_at');

        if ($scene !== '') {
            $query->where('scene', $scene);
        }

        $conversations = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'success'   => true,
            'data'      => collect($conversations->items())->map(fn (AgentConversation $conversation) => [
                'id'             => $conversation->id,
                'title'          => $conversation->title ?: '未命名对话',
                'scene'          => $conversation->scene ?: 'admin',
                'messages_count' => $conversation->messages_count ?? 0,
                'updated_at'     => (string) $conversation->updated_at,
            ])->values()->toArray(),
            'total'     => $conversations->total(),
            'page'      => $conversations->currentPage(),
            'per_page'  => $conversations->perPage(),
            'last_page' => $conversations->lastPage(),
        ]);
    }

    /**
     * 删除会话及其消息。
     */
    public function deleteSession(string $id): JsonResponse
    {
        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $conversation = AgentConversation::query()->where('id', $id)->first();
        if (! $conversation) {
            return $this->jsonError('NOT_FOUND', '会话不存在', 404);
        }

        $canDeleteAny = (bool) ($user->is_root || $user->can('ai_session_view_all'));
        if (! $canDeleteAny && (int) $conversation->user_id !== (int) $user->id) {
            return $this->jsonError('FORBIDDEN', '无权删除该会话', 403);
        }

        AgentConversationMessage::query()
            ->where('conversation_id', $conversation->id)
            ->delete();
        $conversation->delete();

        return response()->json([
            'success' => true,
            'message' => '会话已删除',
        ]);
    }

    /**
     * 获取指定会话的完整消息列表。
     */
    public function getConversationMessages(Request $request, string $conversationId): JsonResponse
    {
        $this->logLegacyRouteUsage($request);

        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $conversation = AgentConversation::query()
            ->where('id', $conversationId)
            ->where('user_id', $user->id)
            ->first();

        if (! $conversation) {
            return $this->jsonError('NOT_FOUND', '对话不存在', 404);
        }

        $firstUserMessage = AgentConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('role', 'user')
            ->orderBy('created_at')
            ->first();

        $inferredScene = $firstUserMessage
            ? $this->inferSceneFromAgent((string) ($firstUserMessage->agent ?? ''))
            : '';

        $expectedScene = trim((string) $request->query('scene', ''));
        if ($expectedScene !== '') {
            $expectedScene = $this->normalizeAgentScene($expectedScene);

            if (! $this->conversationMatchesRequestedScene($conversation, $expectedScene, $inferredScene)) {
                return $this->jsonError('SCENE_MISMATCH', '会话不属于当前 Agent 场景', 409);
            }

            $storedScene = trim((string) ($conversation->scene ?? ''));
            if ($storedScene === '' || ($inferredScene !== '' && $storedScene !== $expectedScene && $inferredScene === $expectedScene)) {
                AgentConversation::query()
                    ->where('id', $conversationId)
                    ->update(['scene' => $expectedScene]);
                $conversation->scene = $expectedScene;
            }
        }

        $effectiveScene = trim((string) ($conversation->scene ?? ''));
        if ($effectiveScene === '' && $expectedScene !== '') {
            $effectiveScene = $expectedScene;
        }
        if ($effectiveScene === '' && $inferredScene !== '') {
            $effectiveScene = $inferredScene;
        }

        $messages = AgentConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->orderBy('created_at', 'asc')
            ->get()
            ->filter(fn ($message) => $this->messageBelongsToScene($message, $effectiveScene));

        return response()->json([
            'success' => true,
            'data'    => $this->annotateHumanInLoopResolvedMessages(
                $messages->map(fn ($message, int $index) => [
                    'id'              => $index + 1,
                    'role'            => $message->role,
                    'content'         => $message->content,
                    'message_content' => $this->extractMessageContent($message),
                    'time'            => date('H:i', strtotime($message->created_at)),
                    'tool_meta'       => $this->extractToolMeta($message),
                    'meta'            => is_array($message->meta) ? $message->meta : [],
                ])->values()->toArray()
            ),
            'scene'   => $this->resolveConversationListScene(
                $conversation,
                $messages->first(fn ($message) => $message->role === 'user') ?? $messages->first()
            ),
            'title'   => $conversation->title,
        ]);
    }

    /**
     * 为历史消息中的 selection_helper 卡片补充「已处理」标记（供前端禁用按钮）。
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function annotateHumanInLoopResolvedMessages(array $items): array
    {
        $count = count($items);
        for ($i = 0; $i < $count; $i++) {
            if (($items[$i]['role'] ?? '') !== 'assistant') {
                continue;
            }

            if (! $this->historyPayloadHasSelectionHelper($items[$i])) {
                continue;
            }

            if ($this->historyPayloadHumanInLoopAlreadyResolved($items[$i])) {
                continue;
            }

            $hasLaterCommit = false;
            for ($j = $i + 1; $j < $count; $j++) {
                if ($this->historyPayloadIndicatesHumanInLoopWriteCommitted($items[$j])) {
                    $hasLaterCommit = true;

                    break;
                }
            }

            if (! $hasLaterCommit) {
                continue;
            }

            $items[$i]['meta'] = array_merge($items[$i]['meta'] ?? [], [
                'human_in_loop_resolved' => 'confirmed',
            ]);

            if (is_array($items[$i]['message_content'] ?? null)) {
                $items[$i]['message_content']['meta'] = array_merge(
                    $items[$i]['message_content']['meta'] ?? [],
                    ['human_in_loop_resolved' => 'confirmed']
                );
            }

            if (is_array($items[$i]['tool_meta']['data'] ?? null)) {
                $items[$i]['tool_meta']['data']['_human_in_loop_resolved'] = 'confirmed';
            }
        }

        return $items;
    }

    private function historyPayloadHasSelectionHelper(array $item): bool
    {
        $data = $item['tool_meta']['data'] ?? null;

        return is_array($data)
            && isset($data['selection_helper'])
            && is_array($data['selection_helper']);
    }

    private function historyPayloadHumanInLoopAlreadyResolved(array $item): bool
    {
        if (($item['meta']['human_in_loop_resolved'] ?? '') !== '') {
            return true;
        }

        if (($item['message_content']['meta']['human_in_loop_resolved'] ?? '') !== '') {
            return true;
        }

        return ($item['tool_meta']['data']['_human_in_loop_resolved'] ?? '') !== '';
    }

    private function historyPayloadIndicatesHumanInLoopWriteCommitted(array $item): bool
    {
        if (($item['role'] ?? '') !== 'assistant') {
            return false;
        }

        $textParts = [];
        if (is_string($item['content'] ?? null)) {
            $textParts[] = strip_tags($item['content']);
        }

        $messageContent = $item['message_content'] ?? null;
        if (is_array($messageContent)) {
            $content = $messageContent['content'] ?? null;
            if (is_string($content)) {
                $textParts[] = strip_tags($content);
            }

            if (is_string($messageContent['meta']['summary'] ?? null)) {
                $textParts[] = (string) $messageContent['meta']['summary'];
            }
        }

        if (is_string($item['meta']['summary'] ?? null)) {
            $textParts[] = (string) $item['meta']['summary'];
        }

        if (is_string($item['tool_meta']['message'] ?? null)) {
            $textParts[] = (string) $item['tool_meta']['message'];
        }

        $plain = trim(implode(' ', $textParts));

        return str_contains($plain, '已确认写入：')
            || str_contains($plain, '已确认更新商品')
            || str_contains($plain, '已确认创建商品')
            || str_contains($plain, '已确认更新订单')
            || str_contains($plain, '订单状态已更新')
            || str_contains($plain, '已确认创建客户')
            || str_contains($plain, '已确认更新客户')
            || str_contains($plain, '已确认删除客户')
            || str_contains($plain, '已确认删除商品')
            || str_contains($plain, '已确认创建退款')
            || str_contains($plain, '已确认移除客户收藏')
            || str_contains($plain, '已确认添加客户收藏')
            || str_contains($plain, '操作已成功执行')
            || str_contains($plain, '」创建成功。');
    }

    /**
     * 从 tool_results 中提取前端渲染所需的 type/data/message。
     */
    private function extractToolMeta($message): ?array
    {
        if ($message->role !== 'assistant' || empty($message->tool_results)) {
            return null;
        }

        $toolResults = $message->tool_results;
        if (! is_array($toolResults) || empty($toolResults)) {
            return null;
        }

        // 取最后一个工具结果（通常是最重要的展示结果）
        $lastResult = end($toolResults);
        $result     = $lastResult['result'] ?? null;

        if (! is_string($result)) {
            return null;
        }

        $decoded = json_decode($result, true);
        if (! is_array($decoded)) {
            return null;
        }

        return [
            'type'    => $decoded['meta']['type'] ?? null,
            'data'    => $decoded['data']         ?? null,
            'message' => $decoded['message']      ?? '',
        ];
    }

    /**
     * 统一构造历史消息的 message_content 结构。
     */
    private function extractMessageContent($message): ?array
    {
        if ($message->role !== 'assistant') {
            return null;
        }

        $messageMeta          = $this->normalizeHistoryMessageMeta($message);
        $storedMessageContent = $messageMeta['message_content'] ?? null;
        if (in_array($messageMeta['source'] ?? '', ['confirmation_result', 'confirmation_result_failed'], true)
            && is_array($storedMessageContent)) {
            return array_merge($storedMessageContent, [
                'meta' => array_merge(
                    is_array($storedMessageContent['meta'] ?? null) ? $storedMessageContent['meta'] : [],
                    ['source' => 'history_confirmation_result']
                ),
            ]);
        }

        $toolMeta = $this->extractToolMeta($message);
        if (is_array($toolMeta) && ! empty($toolMeta['type'])) {
            $data = $toolMeta['data'] ?? null;
            if ($data === null || $data === '') {
                $summary = trim((string) ($toolMeta['message'] ?? ''));
                if ($summary !== '') {
                    $data = $summary;
                } else {
                    $decodedContent = json_decode((string) $message->content, true);
                    if (is_array($decodedContent) && array_key_exists('success', $decodedContent)) {
                        $envelopeText = trim((string) ($decodedContent['message'] ?? $decodedContent['error'] ?? ''));
                        $data         = $envelopeText !== '' ? $envelopeText : '操作失败，请稍后重试。';
                    } else {
                        $data = $message->content;
                    }
                }
            }

            // 如果工具返回包含 html 字段（如商品详情卡片），优先使用 html 渲染
            if (is_array($data) && isset($data['html']) && is_string($data['html']) && trim($data['html']) !== '') {
                return $this->buildMessageContent(
                    type: 'richtext',
                    content: $data['html'],
                    meta: ['source' => 'history_tool_meta_html']
                );
            }

            if ($this->isTrivialToolWriteResultData($data)) {
                $plainContent = trim((string) $message->content);
                if ($plainContent !== '' && ! $this->looksLikeToolResultEnvelopeText($plainContent)) {
                    return $this->buildMessageContent(
                        type: 'text',
                        content: $plainContent,
                        meta: ['source' => 'history_confirmation_plain_text']
                    );
                }
            }

            return $this->buildMessageContent(
                type: (string) $toolMeta['type'],
                content: $data,
                meta: ['source' => 'history_tool_meta']
            );
        }

        $decoded = json_decode((string) $message->content, true);
        if (is_array($decoded) && isset($decoded['type']) && array_key_exists('content', $decoded)) {
            return $this->buildMessageContent(
                type: (string) ($decoded['type'] ?? 'text'),
                content: $decoded['content'],
                meta: ['source' => 'history_message_content']
            );
        }

        if (is_array($decoded) && array_key_exists('success', $decoded)) {
            $text = trim((string) ($decoded['message'] ?? $decoded['error'] ?? ''));
            if ($text === '') {
                $text = ($decoded['success'] ?? true) === false
                    ? '操作失败，请稍后重试。'
                    : (string) $message->content;
            }

            return $this->buildMessageContent(
                type: 'text',
                content: $text,
                meta: array_merge(
                    is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [],
                    ['source' => 'history_tool_envelope']
                )
            );
        }

        return $this->buildMessageContent(
            type: 'text',
            content: (string) $message->content,
            meta: ['source' => 'history_plain_text']
        );
    }

    /**
     * 历史会话列表（带首条消息预览）。
     */
    public function getHistory(Request $request): JsonResponse
    {
        $this->logLegacyRouteUsage($request);

        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $conversations = AgentConversation::forUser($user->id)
            ->recent()
            ->paginate((int) $request->input('per_page', 20), ['*'], 'page', (int) $request->input('page', 1));

        $items = [];
        foreach ($conversations->items() as $conversation) {
            $this->repairConversationSceneFromMessages($conversation);
            $items = array_merge($items, $this->buildHistoryItemsForConversation($conversation));
        }

        usort($items, static function (array $left, array $right): int {
            return strcmp($right['sort_at'] ?? '', $left['sort_at'] ?? '');
        });

        return response()->json([
            'success'   => true,
            'data'      => array_values($items),
            'total'     => count($items),
            'page'      => $conversations->currentPage(),
            'per_page'  => $conversations->perPage(),
            'last_page' => $conversations->lastPage(),
        ]);
    }

    /**
     * 为单个会话生成历史条目（同一会话内按 Agent 场景拆分，避免商品消息被订单/客户会话“吞掉”）。
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildHistoryItemsForConversation(AgentConversation $conversation): array
    {
        $userMessages = AgentConversationMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('role', 'user')
            ->orderBy('created_at')
            ->get();

        if ($userMessages->isEmpty()) {
            return [$this->formatHistoryItem($conversation, null, $this->resolveConversationListScene($conversation, null))];
        }

        $sceneGroups = [];
        foreach ($userMessages as $message) {
            $scene = $this->inferSceneFromAgent((string) ($message->agent ?? ''));
            if ($scene === '' || $scene === 'chat') {
                $scene = $this->resolveConversationListScene($conversation, $message);
            }

            if (! isset($sceneGroups[$scene])) {
                $sceneGroups[$scene] = $message;
            }
        }

        $items = [];
        foreach ($sceneGroups as $scene => $firstMessageInScene) {
            $items[] = $this->formatHistoryItem($conversation, $firstMessageInScene, $scene);
        }

        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatHistoryItem(AgentConversation $conversation, ?AgentConversationMessage $message, string $scene): array
    {
        $previewSource = $message?->content ?? '';
        $sortAt        = $message?->created_at     ?? $conversation->updated_at;

        return [
            'id'          => $conversation->id,
            'history_key' => $conversation->id . ':' . $scene,
            'title'       => $previewSource !== ''
                ? mb_substr($previewSource, 0, 50)
                : ($conversation->title ?: '未命名对话'),
            'preview'     => $previewSource !== '' ? mb_substr($previewSource, 0, 50) . '...' : '暂无消息',
            'time'        => $this->formatTimeAgo($sortAt),
            'scene'       => $scene,
            'sort_at'     => (string) $sortAt,
        ];
    }

    /**
     * 尝试用首条 user 消息的 agent 补全会话 scene（修复流式创建时 scene 未写入的脏数据）。
     */
    private function repairConversationSceneFromMessages(AgentConversation $conversation): void
    {
        if (trim((string) ($conversation->scene ?? '')) !== '') {
            return;
        }

        $firstUserMessage = AgentConversationMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('role', 'user')
            ->orderBy('created_at')
            ->first();

        if (! $firstUserMessage) {
            return;
        }

        $scene = $this->inferSceneFromAgent((string) ($firstUserMessage->agent ?? ''));
        if ($scene === '' || $scene === 'chat') {
            return;
        }

        AgentConversation::query()
            ->where('id', $conversation->id)
            ->update(['scene' => $scene]);

        $conversation->scene = $scene;
    }

    /**
     * 清空当前用户的全部会话历史。
     */
    public function clearHistory(): JsonResponse
    {
        $this->logLegacyRouteUsage(request());

        $user = current_user();
        if (! $user) {
            return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
        }

        $conversationIds = AgentConversation::forUser($user->id)->pluck('id')->toArray();
        if (empty($conversationIds)) {
            return response()->json([
                'success' => true,
                'message' => '没有可清空的记录',
            ]);
        }

        AgentConversationMessage::query()->whereIn('conversation_id', $conversationIds)->delete();
        AgentConversation::forUser($user->id)->delete();

        return response()->json([
            'success' => true,
            'message' => '历史记录已清空',
        ]);
    }

    private function normalizeHistoryMessageMeta(object $message): array
    {
        $meta = $message->meta ?? [];

        if (is_string($meta)) {
            $decoded = json_decode($meta, true);

            return is_array($decoded) ? $decoded : [];
        }

        return is_array($meta) ? $meta : [];
    }

    private function isTrivialToolWriteResultData(mixed $data): bool
    {
        if (! is_array($data) || $data === []) {
            return false;
        }

        $keys = array_keys($data);

        return $keys === ['id'] || (count($keys) === 1 && array_key_exists('id', $data));
    }

    private function looksLikeToolResultEnvelopeText(string $text): bool
    {
        $trimmed = trim($text);
        if ($trimmed === '' || ! str_starts_with($trimmed, '{')) {
            return false;
        }

        $decoded = json_decode($trimmed, true);

        return is_array($decoded) && array_key_exists('success', $decoded);
    }
}
