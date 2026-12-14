<?php

namespace Beike\Ai\Http\Controllers\Admin\Concerns;

/**
 * 消息内容封装 Concern。
 *
 * 职责：
 * - 统一生成前端消费的 message_content 结构（type/content/meta）。
 * - 将工具结果转换为可渲染内容。
 */
trait AiConversationMessageContentConcern
{
    /**
     * 构造标准消息体。
     */
    private function buildMessageContent(string $type, mixed $content, mixed $meta = []): array
    {
        $allowedTypes   = ['text', 'richtext', 'image', 'card', 'table', 'list', 'confirmation', 'markdown', 'blocks'];
        $normalizedType = in_array($type, $allowedTypes, true) ? $type : 'text';

        if ($content === null) {
            $content = '';
        }

        return [
            'type'    => $normalizedType,
            'content' => $content,
            'meta'    => is_array($meta) ? $meta : [],
        ];
    }

    /**
     * 将 ToolRouter 结果转换为 message_content。
     */
    private function messageContentFromToolRouterResult(array $result): array
    {
        $meta           = $result['meta'] ?? [];
        $toolMessage    = (string) ($result['message'] ?? '');
        $content        = $result['data'] ?? null;
        $isConfirmation = is_array($content) && (($content['confirmation_required'] ?? false) === true);

        if ($isConfirmation) {
            return $this->buildMessageContent('confirmation', $content, array_merge($meta, [
                'summary' => (string) ($content['confirmation_message'] ?? $toolMessage),
            ]));
        }

        if ($content === null || $content === '') {
            if (($result['success'] ?? true) === false) {
                return $this->buildMessageContent('text', $toolMessage, array_merge($meta, [
                    'summary' => $toolMessage,
                ]));
            }

            return $this->buildMessageContent('text', ['message' => $toolMessage], array_merge($meta, [
                'summary' => $toolMessage,
            ]));
        }

        $message = $this->messageBuilder->build($content);

        // 工具已渲染 HTML（如商品详情卡片）时，统一走 richtext，避免前端把 HTML 字符串当 card 数据对象解析
        if (is_array($content) && isset($content['html']) && is_string($content['html']) && trim($content['html']) !== '') {
            return $this->buildMessageContent('richtext', $content['html'], array_merge($meta, [
                'summary' => $message->summary ?? '',
            ]));
        }

        return $this->buildMessageContent($message->type, $content, array_merge($meta, [
            'summary' => $message->summary ?? '',
        ]));
    }

    /**
     * 判断 message_content 是否已是可直出 HTML（如商品卡片），此时不应再附带 LLM/complete 文本。
     */
    private function isPreRenderedHtmlMessageContent(?array $messageContent): bool
    {
        if (! is_array($messageContent)) {
            return false;
        }

        if (($messageContent['type'] ?? '') !== 'richtext') {
            return false;
        }

        $html = $messageContent['content'] ?? '';
        if (! is_string($html) || trim($html) === '') {
            return false;
        }

        return str_contains($html, 'ai-product-card')
            || str_contains($html, 'ai-product-field')
            || str_contains($html, 'ai-product-list')
            || str_contains($html, 'ai-article-card')
            || str_contains($html, 'ai-article-list')
            || str_contains($html, 'ai-block')
            || str_contains($html, 'ai-tool-result-notice');
    }

    /**
     * 直连工具成功且已输出 HTML 卡片时，assistant 文本留空，避免历史/complete 覆盖卡片。
     */
    private function resolveDirectToolAssistantText(?array $messageContent, string $fallback = ''): string
    {
        if ($this->isPreRenderedHtmlMessageContent($messageContent)) {
            return '';
        }

        return $fallback;
    }

    /**
     * 解码 Agent/流式工具 result 字段（字符串或数组）。
     */
    private function decodeToolResultPayload(mixed $result): ?array
    {
        if (is_array($result)) {
            return $result;
        }

        if (! is_string($result)) {
            return null;
        }

        $trimmed = trim($result);
        if ($trimmed === '' || (! str_starts_with($trimmed, '{') && ! str_starts_with($trimmed, '['))) {
            return null;
        }

        $decoded = json_decode($trimmed, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * 从 Agent 工具 result 构造 message_content。
     */
    private function messageContentFromAgentToolResult(mixed $result): ?array
    {
        $decoded = $this->decodeToolResultPayload($result);
        if ($decoded === null || ($decoded['success'] ?? true) === false) {
            return null;
        }

        return $this->messageContentFromToolDecoded($decoded);
    }

    /**
     * 从 Agent toolResults 集合中提取最后一个可直出 HTML 的 message_content。
     *
     * @param iterable<int, object|array<string, mixed>> $toolResults
     */
    private function resolvePreRenderedMessageContentFromToolResults(iterable $toolResults): ?array
    {
        $last = null;

        foreach ($toolResults as $toolResult) {
            $result = is_object($toolResult) && isset($toolResult->result)
                ? $toolResult->result
                : (is_array($toolResult) ? ($toolResult['result'] ?? null) : null);

            $messageContent = $this->messageContentFromAgentToolResult($result);
            if ($this->isPreRenderedHtmlMessageContent($messageContent)) {
                $last = $messageContent;
            }
        }

        return $last;
    }

    /**
     * 从 Agent 流式 events 中提取最后一个可直出 HTML 的 message_content。
     *
     * @param iterable<int, object> $events
     */
    private function resolvePreRenderedMessageContentFromStreamEvents(iterable $events): ?array
    {
        $last = null;

        foreach ($events as $event) {
            if (! is_object($event) || ! method_exists($event, 'toArray')) {
                continue;
            }

            $eventArray = $event->toArray();
            if (($eventArray['type'] ?? '') !== 'tool_result') {
                continue;
            }

            $messageContent = $this->messageContentFromAgentToolResult($eventArray['result'] ?? null);
            if ($this->isPreRenderedHtmlMessageContent($messageContent)) {
                $last = $messageContent;
            }
        }

        return $last;
    }

    /**
     * 为 Agent 流式 tool_result SSE 事件注入 message_content，便于前端直出卡片。
     *
     * @param array<string, mixed> $eventArray
     * @return array<string, mixed>
     */
    private function enrichAgentStreamToolResultEvent(array $eventArray): array
    {
        if (($eventArray['type'] ?? '') !== 'tool_result') {
            return $eventArray;
        }

        $decoded = $this->decodeToolResultPayload($eventArray['result'] ?? null);
        if ($decoded === null) {
            return $eventArray;
        }

        $messageContent                = $this->messageContentFromToolDecoded($decoded);
        $eventArray['message_content'] = $messageContent;
        $eventArray['tool']            = $eventArray['tool_name'] ?? ($decoded['meta']['tool'] ?? null);
        $eventArray['result']          = $decoded;

        return $eventArray;
    }

    /**
     * 构建 Agent 流式 complete 事件 payload。
     *
     * @return array<string, mixed>
     */
    private function buildAgentStreamCompletePayload(
        ?string $conversationId,
        string $scene,
        string $userMessage,
        string $responseText,
        ?array $preRenderedMessageContent,
        string $source,
        string $requestId,
        bool $error = false
    ): array {
        $sanitizedText = $this->sanitizeQueryResponseText($scene, $userMessage, $responseText);
        $completeText  = $this->resolveDirectToolAssistantText($preRenderedMessageContent, $sanitizedText);

        $payload = [
            'type'            => 'complete',
            'conversation_id' => $conversationId,
            'text'            => $completeText,
            'content'         => $completeText,
            'message_content' => $this->isPreRenderedHtmlMessageContent($preRenderedMessageContent)
                ? $preRenderedMessageContent
                : $this->buildMessageContent(
                    type: 'text',
                    content: $completeText,
                    meta: ['source' => $source, 'request_id' => $requestId]
                ),
            'meta'            => ['source' => $source, 'request_id' => $requestId],
        ];

        if ($error) {
            $payload['error'] = true;
        }

        return $payload;
    }

    /**
     * 构建 Agent 非流式 JSON 响应中的 message_content 与展示文本。
     *
     * @return array{message_content: array<string, mixed>, text: string, type: string}
     */
    private function buildAgentPromptResponsePresentation(
        string $scene,
        string $userMessage,
        string $responseText,
        iterable $toolResults
    ): array {
        $preRenderedMessageContent = $this->resolvePreRenderedMessageContentFromToolResults($toolResults);
        $sanitizedText             = $this->sanitizeQueryResponseText($scene, $userMessage, $responseText);
        $displayText               = $this->resolveDirectToolAssistantText($preRenderedMessageContent, $sanitizedText);

        if ($this->isPreRenderedHtmlMessageContent($preRenderedMessageContent)) {
            return [
                'message_content' => $preRenderedMessageContent,
                'text'            => $displayText,
                'type'            => 'richtext',
            ];
        }

        return [
            'message_content' => $this->buildMessageContent(
                type: 'text',
                content: $displayText,
                meta: ['source' => 'agent_prompt']
            ),
            'text' => $displayText,
            'type' => 'text',
        ];
    }

    /**
     * 将工具原始 decoded 结构转换为 message_content。
     */
    private function messageContentFromToolDecoded(array $decoded, string $fallbackMessage = ''): array
    {
        if (($decoded['success'] ?? true) === false) {
            $text = trim((string) ($decoded['message'] ?? $decoded['error'] ?? $fallbackMessage));
            if ($text === '') {
                $text = '操作失败，请稍后重试。';
            }

            return $this->buildMessageContent(
                type: 'text',
                content: $text,
                meta: array_merge(
                    is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [],
                    ['summary' => $text]
                )
            );
        }

        $messageData = $decoded['data'] ?? null;
        if ($messageData === null || $messageData === '') {
            $messageData = ['message' => $fallbackMessage !== '' ? $fallbackMessage : (string) ($decoded['message'] ?? '')];
        }

        $meta         = is_array($decoded['meta'] ?? null) ? $decoded['meta'] : [];
        $declaredType = trim((string) ($meta['type'] ?? ''));
        $allowedTypes = ['text', 'richtext', 'image', 'card', 'table', 'list', 'confirmation', 'markdown', 'blocks'];

        if (
            is_array($messageData)
            && (($messageData['confirmation_required'] ?? false) === true)
        ) {
            return $this->buildMessageContent('confirmation', $messageData, array_merge($meta, [
                'summary' => (string) ($messageData['confirmation_message'] ?? $decoded['message'] ?? ''),
            ]));
        }

        if ($declaredType === 'text') {
            if (is_array($messageData) && $this->messageDataIsStructuredCard($messageData)) {
                $message = $this->messageBuilder->build($messageData);

                return $this->buildMessageContent(
                    type: 'card',
                    content: $message->data ?? $messageData,
                    meta: array_merge($meta, ['summary' => $message->summary ?? ''])
                );
            }

            $text = '';

            if (is_array($messageData) && is_string($messageData['message'] ?? null)) {
                $text = trim((string) $messageData['message']);
            }

            if ($text === '') {
                $text = trim((string) ($decoded['message'] ?? ''));
            }

            if ($text === '') {
                $text = trim($fallbackMessage);
            }

            return [
                'type'    => 'text',
                'content' => $text,
                'meta'    => array_merge($meta, ['summary' => $text]),
            ];
        }

        if (
            is_array($messageData)
            && isset($messageData['html'])
            && is_string($messageData['html'])
            && trim($messageData['html']) !== ''
        ) {
            $message = $this->messageBuilder->build($messageData);

            return [
                'type'    => 'richtext',
                'content' => $messageData['html'],
                'meta'    => array_merge($meta, ['summary' => $message->summary ?? '']),
            ];
        }

        if ($declaredType !== '' && in_array($declaredType, $allowedTypes, true)) {
            $message = $this->messageBuilder->build($messageData);

            return [
                'type'    => $declaredType,
                'content' => $message->data ?? $messageData,
                'meta'    => array_merge($meta, ['summary' => $message->summary ?? '']),
            ];
        }

        $message = $this->messageBuilder->build($messageData);

        return [
            'type'    => $message->type,
            'content' => $message->data,
            'meta'    => array_merge(
                $meta,
                [
                    'summary' => $message->summary ?? '',
                ]
            ),
        ];
    }

    /**
     * meta.type=text 但 data 含多字段/嵌套结构时，应走 card 而非纯文本。
     */
    private function messageDataIsStructuredCard(array $messageData): bool
    {
        if ($messageData === []) {
            return false;
        }

        if (($messageData['confirmation_required'] ?? false) === true) {
            return false;
        }

        if (isset($messageData['form_helper']) || isset($messageData['selection_helper'])) {
            return false;
        }

        if (isset($messageData['html']) && is_string($messageData['html']) && trim($messageData['html']) !== '') {
            return false;
        }

        $keys = array_keys($messageData);
        if (count($keys) === 1 && in_array($keys[0], ['message', 'text'], true)) {
            return false;
        }

        if (isset($messageData['items']) && is_array($messageData['items'])) {
            return true;
        }

        foreach ($messageData as $value) {
            if (is_array($value)) {
                return true;
            }
        }

        return count($keys) > 1;
    }
}
