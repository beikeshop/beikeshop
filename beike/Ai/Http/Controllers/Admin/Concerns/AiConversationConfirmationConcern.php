<?php

namespace Beike\Ai\Http\Controllers\Admin\Concerns;

use App\AgentConversationMessage;
use Beike\Ai\Services\Intent\ConfirmationSemanticsService;
use Beike\Ai\Support\AiIntentGuardConfig;
use Beike\Ai\Support\AiWriteToolFeedback;
use Beike\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/**
 * 待确认操作 Concern（Human-in-the-loop）。
 *
 * 职责：
 * - 识别确认/取消输入。
 * - 执行待确认工具调用并返回统一响应结构。
 */
trait AiConversationConfirmationConcern
{
    /**
     * 处理输入中的确认语义，必要时直接返回确认结果。
     */
    private function handlePendingConfirmationInput(array $validated, AdminUser $adminUser): ?JsonResponse
    {
        $scene           = (string) ($validated['scene'] ?? 'admin');
        $clientSessionId = (string) ($validated['client_session_id'] ?? 'default');
        $conversationId  = isset($validated['conversation_id']) ? (string) $validated['conversation_id'] : null;
        $message         = trim((string) ($validated['message'] ?? ''));
        $history         = $this->loadRecentConversationHistoryForConfirmation($validated);
        $semantics       = app(ConfirmationSemanticsService::class);
        $inputClass      = $semantics->classify($message, $history, $scene);

        $pending = $this->pendingConfirmationService->current(
            (int) $adminUser->id,
            $scene,
            $clientSessionId,
            $conversationId
        );

        // 兜底：当 key 不匹配时，通过 confirmation_id 直接查找
        if (! $pending && $this->hasDirectConfirmationPayload($validated)) {
            $confirmationId = (string) ($validated['confirmation_payload']['confirmation_id'] ?? '');
            if ($confirmationId !== '') {
                $pending = $this->pendingConfirmationService->findByConfirmationId(
                    (int) $adminUser->id,
                    $scene,
                    $confirmationId
                );
            }
        }

        // 卡片「确认执行 / 取消」：空 message + confirmation_payload，必须优先于 pending 文本拦截
        if ($this->hasDirectConfirmationPayload($validated)) {
            $action = $this->extractConfirmationActionFromPayload($validated);

            if ($action === 'cancel') {
                $pendingForCancel = $pending ?? [
                    'tool_name' => (string) ($validated['confirmation_payload']['tool_name'] ?? ''),
                    'arguments' => (array) ($validated['confirmation_payload']['arguments'] ?? []),
                ];

                return $this->respondConfirmationCancelled($adminUser, $validated, $pendingForCancel);
            }

            return $this->executeDirectConfirmation($validated, $adminUser);
        }

        if ($pending && $inputClass === ConfirmationSemanticsService::CLASS_BUSINESS_WRITE) {
            $this->pendingConfirmationService->cancel(
                (int) $adminUser->id,
                $scene,
                $clientSessionId,
                $conversationId
            );
            $pending = null;
        }

        if (! $pending) {
            // 消息是"确认/取消"但找不到待确认记录，说明已过期或已被处理。
            // 返回明确提示，避免回退到 LLM 将"确认"当作普通消息再次触发工具调用。
            if (
                $inputClass    === ConfirmationSemanticsService::CLASS_HITL_CONFIRM
                || $inputClass === ConfirmationSemanticsService::CLASS_HITL_CANCEL
            ) {
                $assistantMessage = '当前没有待确认的写操作。若您希望把优化结果写入数据，请直接说“应用结果”或明确说明要更新的字段与内容。';
                $conversationId   = $this->persistChatExchange(
                    $adminUser,
                    $validated,
                    $message,
                    $assistantMessage,
                    ['source' => 'confirmation_no_pending']
                );

                return response()->json([
                    'success'         => true,
                    'message'         => $assistantMessage,
                    'conversation_id' => $conversationId ?? $validated['conversation_id'] ?? null,
                ]);
            }

            return null;
        }

        if ($inputClass === ConfirmationSemanticsService::CLASS_HITL_CONFIRM) {
            return $this->executePendingConfirmation($pending, $validated, $adminUser);
        }

        if ($inputClass === ConfirmationSemanticsService::CLASS_HITL_CANCEL) {
            return $this->respondConfirmationCancelled($adminUser, $validated, $pending);
        }

        if ($inputClass === ConfirmationSemanticsService::CLASS_BUSINESS_WRITE) {
            $this->pendingConfirmationService->cancel(
                (int) $adminUser->id,
                $scene,
                $clientSessionId,
                $conversationId
            );

            return null;
        }

        if ($message !== '') {
            $assistantMessage = '当前有待确认的写操作。请回复“确认”继续，或回复“取消”终止。';
            $conversationId   = $this->persistChatExchange(
                $adminUser,
                $validated,
                $message,
                $assistantMessage,
                ['source' => 'confirmation_pending_reminder']
            );

            return response()->json([
                'success'         => true,
                'message'         => $assistantMessage,
                'conversation_id' => $conversationId ?? $validated['conversation_id'] ?? null,
            ]);
        }

        return null;
    }

    /**
     * 将客户端临时会话提升为正式 conversation 关联，避免上下文丢失。
     */
    private function promotePendingConfirmationConversation(
        AdminUser $adminUser,
        string $scene,
        array $validated,
        ?string $conversationId
    ): void {
        if (! is_string($conversationId) || trim($conversationId) === '') {
            return;
        }

        $this->pendingConfirmationService->promoteConversation(
            adminUserId: (int) $adminUser->id,
            scene: $scene,
            clientSessionId: (string) ($validated['client_session_id'] ?? 'default'),
            conversationId: $conversationId
        );
    }

    /**
     * 执行已登记的待确认操作。
     */
    private function executePendingConfirmation(array $pending, array $validated, AdminUser $adminUser): JsonResponse
    {
        $tool      = $this->ai->tool($pending['tool_name']);
        $rawResult = $tool->execute(array_merge($pending['arguments'], [
            '__confirmation_id' => $pending['id'],
        ]));

        $decoded = json_decode((string) $rawResult, true);
        $success = (bool) ($decoded['success'] ?? false);

        // 确认后清理待确认记录，防止后续消息被误拦截
        $this->pendingConfirmationService->cancel(
            (int) ($pending['admin_user_id'] ?? 0),
            (string) ($pending['scene'] ?? ''),
            (string) ($pending['client_session_id'] ?? 'default'),
            $pending['conversation_id'] ?? null,
        );

        $messageContent = $this->buildPendingExecutionMessageContent($pending, $decoded);
        $summary        = $this->formatPendingExecutionMessage($pending, $decoded);
        $conversationId = $this->persistConfirmationResultMessage(
            $adminUser,
            $validated,
            $pending,
            $decoded,
            $messageContent,
            $summary
        );

        return response()->json([
            'success'               => $success,
            'message'               => $this->formatPendingExecutionMessage($pending, $decoded),
            'data'                  => $decoded['data']              ?? null,
            'message_content'       => $messageContent,
            'conversation_id'       => $conversationId ?? $validated['conversation_id'] ?? null,
            'confirmation_resolved' => $success,
        ], $success ? 200 : 400);
    }

    /**
     * 判断请求是否携带可直接执行确认的 payload。
     */
    private function hasDirectConfirmationPayload(array $validated): bool
    {
        $payload = $validated['confirmation_payload'] ?? null;

        return is_array($payload)
            && is_string($payload['tool_name'] ?? null)
            && trim((string) $payload['tool_name']) !== ''
            && is_array($payload['arguments'] ?? null);
    }

    /**
     * 直接执行确认 payload（包含需要先确认的兜底流程）。
     */
    private function executeDirectConfirmation(array $validated, AdminUser $adminUser): JsonResponse
    {
        $payload         = $validated['confirmation_payload'];
        $tool            = $this->ai->tool((string) $payload['tool_name']);
        $arguments       = (array) $payload['arguments'];
        $confirmationId  = (string) ($payload['confirmation_id'] ?? '');
        $scene           = (string) ($validated['scene'] ?? 'admin');
        $clientSessionId = (string) ($validated['client_session_id'] ?? 'default');
        $conversationId  = isset($validated['conversation_id']) ? (string) $validated['conversation_id'] : null;

        if ($this->extractConfirmationActionFromPayload($validated) === 'cancel') {
            return $this->respondConfirmationCancelled($adminUser, $validated, [
                'tool_name' => (string) $payload['tool_name'],
                'arguments' => $arguments,
            ]);
        }

        // 固定化流程：如果没有 confirmation_id，先创建待确认记录并返回确认卡片
        if ($confirmationId === '') {
            $rawResult              = $tool->execute($arguments);
            $decoded                = json_decode((string) $rawResult, true);
            $data                   = is_array($decoded['data'] ?? null) ? $decoded['data'] : [];
            $isConfirmationRequired = (bool) ($data['confirmation_required'] ?? false);

            if ($isConfirmationRequired) {
                $confirmationPayload = [
                    'confirmation_id' => $data['confirmation_id'] ?? null,
                    'tool_name'       => $data['tool_name']       ?? (string) $payload['tool_name'],
                    'arguments'       => $data['arguments']       ?? $arguments,
                    'ui'              => $data['ui']              ?? [],
                ];

                return response()->json([
                    'success'               => true,
                    'message'               => (string) ($data['confirmation_message'] ?? '该操作需要确认后执行。'),
                    'confirmation_required' => true,
                    'confirmation_payload'  => $confirmationPayload,
                    'confirmation_ui'       => $data['ui']                   ?? [],
                    'conversation_id'       => $validated['conversation_id'] ?? null,
                    'type'                  => 'confirmation',
                    'content'               => [
                        'message' => (string) ($data['confirmation_message'] ?? '该操作需要确认后执行。'),
                        ...$confirmationPayload,
                    ],
                    'message_content'       => $this->buildMessageContent(
                        type: 'confirmation',
                        content: [
                            'message' => (string) ($data['confirmation_message'] ?? '该操作需要确认后执行。'),
                            ...$confirmationPayload,
                        ],
                        meta: ['source' => 'direct_tool_confirmation']
                    ),
                    'meta'                  => ['source' => 'direct_tool_confirmation'],
                ]);
            }

            // 表单采集 / 人在闭环卡片已确认：首次 execute 即完成写入，避免重复执行
            if (($arguments['__confirmation_bypass'] ?? false) === true) {
                $success = (bool) ($decoded['success'] ?? false);

                // 列表卡片翻页：只返回 HTML，不落库，避免污染会话时间线
                if (($arguments['__list_pagination'] ?? false) === true) {
                    return response()->json([
                        'success'         => $success,
                        'message'         => (string) ($decoded['message'] ?? ''),
                        'data'            => $decoded['data'] ?? null,
                        'message_content' => $this->messageContentFromToolDecoded($decoded),
                        'conversation_id' => $validated['conversation_id'] ?? null,
                    ], $success ? 200 : 400);
                }

                $pending = [
                    'tool_name' => (string) $payload['tool_name'],
                    'arguments' => $arguments,
                ];

                $this->pendingConfirmationService->cancel(
                    (int) ($this->getCurrentAdminUserId() ?? 0),
                    $scene,
                    $clientSessionId,
                    $conversationId
                );

                $messageContent = $this->buildPendingExecutionMessageContent($pending, $decoded);
                $summary        = $this->formatPendingExecutionMessage($pending, $decoded);
                $conversationId = $this->persistConfirmationResultMessage(
                    $adminUser,
                    $validated,
                    $pending,
                    $decoded,
                    $messageContent,
                    $summary
                );

                return response()->json([
                    'success'               => $success,
                    'message'               => $summary,
                    'data'                  => $decoded['data'] ?? null,
                    'message_content'       => $messageContent,
                    'conversation_id'       => $conversationId ?? $validated['conversation_id'] ?? null,
                    'confirmation_resolved' => $success,
                ], $success ? 200 : 400);
            }
        }

        $rawResult = $tool->execute(array_merge($arguments, [
            '__confirmation_id'     => $confirmationId,
            '__confirmation_action' => strtolower((string) ($arguments['__confirmation_action'] ?? 'confirm')),
        ]));

        $decoded = json_decode((string) $rawResult, true);
        $success = (bool) ($decoded['success'] ?? false);
        $pending = [
            'tool_name' => (string) $payload['tool_name'],
            'arguments' => $arguments,
        ];

        // 确认后清理待确认记录，防止后续消息被误拦截
        $this->pendingConfirmationService->cancel(
            (int) ($this->getCurrentAdminUserId() ?? 0),
            $scene,
            $clientSessionId,
            $conversationId
        );

        $messageContent = $this->buildPendingExecutionMessageContent($pending, $decoded);
        $summary        = $this->formatPendingExecutionMessage($pending, $decoded);
        $conversationId = $this->persistConfirmationResultMessage(
            $adminUser,
            $validated,
            $pending,
            $decoded,
            $messageContent,
            $summary
        );

        return response()->json([
            'success'               => $success,
            'message'               => $this->formatPendingExecutionMessage($pending, $decoded),
            'data'                  => $decoded['data']              ?? null,
            'message_content'       => $messageContent,
            'conversation_id'       => $conversationId ?? $validated['conversation_id'] ?? null,
            'confirmation_resolved' => $success,
        ], $success ? 200 : 400);
    }

    /**
     * 确认流程中用户侧消息文案（HIL 点确定时 message 为空，补默认文案以便落库）。
     */
    private function resolveConfirmationUserMessage(array $validated): string
    {
        $userMessage = trim((string) ($validated['message'] ?? ''));
        if ($userMessage !== '') {
            return $userMessage;
        }

        if ($this->hasDirectConfirmationPayload($validated)) {
            return '确认写入';
        }

        return '';
    }

    /**
     * HIL / 直连取消时用户侧消息文案。
     */
    private function resolveConfirmationCancelUserMessage(array $validated): string
    {
        $userMessage = trim((string) ($validated['message'] ?? ''));
        if ($userMessage !== '') {
            return $userMessage;
        }

        if ($this->hasDirectConfirmationPayload($validated)) {
            return '取消写入';
        }

        return '取消';
    }

    /**
     * 从 confirmation_payload.arguments 提取 confirm / cancel 动作。
     */
    private function extractConfirmationActionFromPayload(array $validated): ?string
    {
        if (! $this->hasDirectConfirmationPayload($validated)) {
            return null;
        }

        $arguments = (array) ($validated['confirmation_payload']['arguments'] ?? []);
        $action    = strtolower(trim((string) ($arguments['__confirmation_action'] ?? '')));

        if ($action === 'confirm' || $action === 'cancel') {
            return $action;
        }

        return null;
    }

    /**
     * 取消待确认操作并落库。
     *
     * @param array<string, mixed> $pending
     */
    private function respondConfirmationCancelled(AdminUser $adminUser, array $validated, array $pending): JsonResponse
    {
        $scene           = (string) ($validated['scene'] ?? 'admin');
        $clientSessionId = (string) ($validated['client_session_id'] ?? 'default');
        $conversationId  = isset($validated['conversation_id']) ? (string) $validated['conversation_id'] : null;

        $this->pendingConfirmationService->cancel(
            (int) $adminUser->id,
            $scene,
            $clientSessionId,
            $conversationId
        );

        $assistantMessage = '已取消操作。';
        $userMessage      = $this->resolveConfirmationCancelUserMessage($validated);

        $persistedConversationId = $this->persistChatExchange(
            $adminUser,
            $validated,
            $userMessage,
            $assistantMessage,
            ['source' => 'confirmation_cancelled']
        );

        if ($persistedConversationId !== null && $persistedConversationId !== '') {
            $productId = (int) ($pending['arguments']['product_id'] ?? 0);
            $toolName  = trim((string) ($pending['tool_name'] ?? ''));
            $this->markHumanInLoopSelectionMessagesResolvedByToolContext(
                $persistedConversationId,
                $productId,
                $toolName,
                'cancelled'
            );
        }

        return response()->json([
            'success'               => true,
            'message'               => $assistantMessage,
            'conversation_id'       => $persistedConversationId ?? $validated['conversation_id'] ?? null,
            'confirmation_resolved' => true,
        ]);
    }

    /**
     * 获取当前管理员 ID。
     */
    private function getCurrentAdminUserId(): ?int
    {
        $user = current_user();

        return $user ? (int) $user->id : null;
    }

    /**
     * 从工具结果集合提取 confirmation 数据块。
     */
    private function extractConfirmationFromToolResults(Collection $toolResults): ?array
    {
        foreach ($toolResults as $toolResult) {
            $result = $toolResult->result ?? null;

            if (is_string($result)) {
                $result = json_decode($result, true);
            }

            if (
                is_array($result)
                && ($result['data']['confirmation_required'] ?? false) === true
            ) {
                return $result['data'];
            }
        }

        return null;
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    private function loadRecentConversationHistoryForConfirmation(array $validated): array
    {
        $conversationId = trim((string) ($validated['conversation_id'] ?? ''));
        if ($conversationId === '') {
            return [];
        }

        $limit = AiIntentGuardConfig::historyContextLimit();

        return AgentConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values()
            ->map(static fn (AgentConversationMessage $msg) => [
                'role'    => (string) $msg->role,
                'content' => (string) $msg->content,
            ])
            ->all();
    }

    /**
     * 判断用户是否在表达“确认执行”。
     */
    private function isConfirmationReply(string $message): bool
    {
        return app(ConfirmationSemanticsService::class)->isHitlConfirm($message);
    }

    /**
     * 判断用户是否在表达“取消执行”。
     */
    private function isCancellationReply(string $message): bool
    {
        return app(ConfirmationSemanticsService::class)->isHitlCancel($message);
    }

    /**
     * 生成确认执行后的统一反馈文案。
     */
    private function formatPendingExecutionMessage(array $pending, array $decoded): string
    {
        if (! ($decoded['success'] ?? false)) {
            $message = trim((string) ($decoded['message'] ?? ''));

            return $message !== '' ? $message : '操作执行失败。';
        }

        if ($special = $this->formatSpecialPendingExecutionMessage($pending, $decoded)) {
            return $special;
        }

        if ($auto = AiWriteToolFeedback::summary($pending, $decoded)) {
            return $auto;
        }

        return $this->formatGenericExecutionSuccessMessage($decoded);
    }

    private function formatSpecialPendingExecutionMessage(array $pending, array $decoded): ?string
    {
        return match ($pending['tool_name'] ?? '') {
            'product_optimization' => $this->formatProductOptimizationExecutionMessage($pending, $decoded),
            'order_status_update'  => $this->formatOrderStatusUpdateExecutionMessage($pending, $decoded),
            'customer_wishlist'    => (($pending['arguments']['action'] ?? 'add') === 'remove')
                ? '已确认移除客户收藏商品。'
                : '已确认添加客户收藏商品。',
            'refund_process'       => '已确认创建退款/退货申请。',
            default                => null,
        };
    }

    private function formatGenericExecutionSuccessMessage(array $decoded): string
    {
        $message = trim((string) ($decoded['message'] ?? ''));

        return $message !== '' ? $message : '操作已成功执行。';
    }

    private function formatOrderStatusUpdateExecutionMessage(array $pending, array $decoded): string
    {
        $orderId = (int) ($decoded['data']['order_id'] ?? $pending['arguments']['order_id'] ?? 0);
        $status  = (string) ($decoded['data']['new_status'] ?? $pending['arguments']['status'] ?? '');

        if ($orderId <= 0) {
            return $this->formatGenericExecutionSuccessMessage($decoded);
        }

        if ($status === '') {
            return "已确认更新订单 #{$orderId} 的状态。";
        }

        $statusLabel = $this->resolveOrderStatusLabel($status);

        return "已确认更新订单 #{$orderId} 的状态为「{$statusLabel}」。";
    }

    private function resolveOrderStatusLabel(string $status): string
    {
        if ($status === '') {
            return '';
        }

        if (function_exists('app') && app()->bound('translator')) {
            $label = trans('order.' . $status);

            if ($label !== 'order.' . $status) {
                return $label;
            }
        }

        return match ($status) {
            'paid'       => '已支付',
            'shipped'    => '已发货',
            'completed'  => '已完成',
            'cancelled'  => '已取消',
            'refunding'  => '退款中',
            'unpaid'     => '待支付',
            default      => $status,
        };
    }

    private function buildPendingExecutionMessageContent(array $pending, array $decoded): array
    {
        if (! ($decoded['success'] ?? false)) {
            return $this->messageContentFromToolDecoded(
                $decoded,
                $this->formatPendingExecutionMessage($pending, $decoded)
            );
        }

        if (($pending['tool_name'] ?? '') === 'product_optimization') {
            return $this->buildProductOptimizationSuccessMessageContent($pending, $decoded);
        }

        if ($auto = AiWriteToolFeedback::build($pending, $decoded)) {
            $type    = str_contains($auto['html'], '<a ') ? 'richtext' : 'text';
            $content = $type === 'richtext' ? $auto['html'] : $auto['summary'];

            return $this->buildMessageContent($type, $content, [
                'summary' => $auto['summary'],
                'source'  => $auto['source'],
            ]);
        }

        return $this->buildConfirmationExecutionTextMessageContent($pending, $decoded);
    }

    private function buildConfirmationExecutionTextMessageContent(array $pending, array $decoded): array
    {
        $summary = $this->formatPendingExecutionMessage($pending, $decoded);

        return $this->buildMessageContent('text', $summary, [
            'summary' => $summary,
            'source'  => 'confirmation_execution_success',
        ]);
    }

    private function buildProductOptimizationSuccessMessageContent(array $pending, array $decoded): array
    {
        $summary   = $this->formatProductOptimizationExecutionMessage($pending, $decoded);
        $productId = (int) ($decoded['data']['id'] ?? $pending['arguments']['product_id'] ?? 0);
        $fieldKey  = (string) ($pending['arguments']['optimize_field'] ?? '');
        $fieldMap  = [
            'title'           => '商品标题',
            'description'     => '商品描述',
            'seo_title'       => 'SEO 标题',
            'seo_keywords'    => 'SEO 关键词',
            'seo_description' => 'SEO 描述',
        ];
        $fieldName = $fieldMap[$fieldKey] ?? '商品内容';

        if ($productId <= 0) {
            return $this->buildMessageContent('text', $summary, [
                'summary' => $summary,
                'source'  => 'product_optimization_success',
            ]);
        }

        $editUrl = e(admin_route('products.edit', ['product' => $productId]));
        $idLink  = '<a href="' . $editUrl . '" class="ai-product-edit-link" target="_blank" rel="noopener noreferrer">#'
            . $productId . '</a>';

        $html = '已确认写入：商品 ' . $idLink . ' 的' . $fieldName . '已更新。';

        return $this->buildMessageContent('richtext', $html, [
            'summary' => $summary,
            'source'  => 'product_optimization_success',
        ]);
    }

    private function formatProductOptimizationExecutionMessage(array $pending, array $decoded): string
    {
        $productId = (int) ($decoded['data']['id'] ?? $pending['arguments']['product_id'] ?? 0);
        $fieldKey  = (string) ($pending['arguments']['optimize_field'] ?? '');
        $fieldMap  = [
            'title'           => '商品标题',
            'description'     => '商品描述',
            'seo_title'       => 'SEO 标题',
            'seo_keywords'    => 'SEO 关键词',
            'seo_description' => 'SEO 描述',
        ];
        $fieldName = $fieldMap[$fieldKey] ?? '商品内容';

        if ($productId > 0) {
            return "已确认写入：商品 #{$productId} 的{$fieldName}已更新。";
        }

        return "已确认写入：{$fieldName}已更新。";
    }
}
