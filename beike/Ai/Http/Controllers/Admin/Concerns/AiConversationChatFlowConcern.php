<?php

namespace Beike\Ai\Http\Controllers\Admin\Concerns;

use App\AgentConversation;
use Beike\Admin\Http\Requests\SendMessageRequest;
use Beike\Ai\Services\Agent\Agents\BaseAgent;
use Beike\Ai\Support\AiPermissionChecker;
use Beike\Models\AdminUser;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * 聊天请求主流程 Concern。
 *
 * 职责：
 * - 统一处理聊天请求生命周期（鉴权、校验、安全、Agent 调用、收尾）。
 * - 统一处理流式/非流式响应的包装与清理。
 */
trait AiConversationChatFlowConcern
{
    /**
     * 聊天流程编排入口（控制器 stream/send 共用）。
     */
    private function handleChatRequest(SendMessageRequest $request, callable $handler): JsonResponse|Response
    {
        $requestId = (string) Str::uuid7();

        try {
            $validated = $request->validated();
            $adminUser = current_user();

            if (! $adminUser) {
                return $this->jsonError('UNAUTHENTICATED', '请先登录', 401);
            }

            $scene              = $this->normalizeAgentScene((string) ($validated['scene'] ?? 'admin'));
            $validated['scene'] = $scene;

            if ($denied = $this->ensureSceneAccess($adminUser, $scene)) {
                return $this->finalizeResponse($denied);
            }

            $forceNew = (bool) ($validated['force_new'] ?? false);
            if ($forceNew) {
                $validated['conversation_id'] = null;
            } else {
                $validated['conversation_id'] = $this->resolveConversationIdForScene(
                    $validated['conversation_id'] ?? null,
                    $scene,
                    $adminUser
                );
            }
            $span  = $this->tracer?->startSpan('ai.chat', ['scene' => $scene]);

            $this->toolExecutionContext->set([
                'request_id'        => $requestId,
                'admin_user_id'     => (int) $adminUser->id,
                'scene'             => $scene,
                'conversation_id'   => $validated['conversation_id']   ?? null,
                'client_session_id' => $validated['client_session_id'] ?? 'default',
                'user_message'      => (string) ($validated['message'] ?? ''),
            ]);

            Log::info('AI chat request started', [
                'request_id'        => $requestId,
                'admin_user_id'     => (int) $adminUser->id,
                'scene'             => $scene,
                'conversation_id'   => $validated['conversation_id'] ?? null,
                'force_new'         => $forceNew,
                'client_session_id' => $validated['client_session_id'] ?? 'default',
            ]);

            // 将 conversation_id 注入 MemoryManager，使记忆按对话隔离
            if (app()->bound(\Beike\Ai\Services\Memory\MemoryManager::class)) {
                $memoryManager = app()->make(\Beike\Ai\Services\Memory\MemoryManager::class);
                $convId        = $validated['conversation_id'] ?? ('new-' . Str::uuid7());
                $memoryManager->setSessionId($convId);
            }

            if ($pendingResponse = $this->handlePendingConfirmationInput($validated, $adminUser)) {
                // 确认路径提前返回时，也需要 promote conversation，否则后续消息可能找不到正确的对话上下文
                // 使用 execution context 中已有的 conversation_id（在 handleChatRequest 开头已设置）
                $convIdForPromotion = $validated['conversation_id'] ?? null;
                $this->promotePendingConfirmationConversation(
                    $adminUser,
                    $scene,
                    $validated,
                    is_string($convIdForPromotion) && trim($convIdForPromotion) !== '' ? $convIdForPromotion : null
                );

                return $this->finalizeResponse($pendingResponse);
            }

            $securityCheck = $this->checkPromptSecurity($validated, $adminUser);
            if ($securityCheck instanceof JsonResponse) {
                return $this->finalizeResponse($securityCheck);
            }

            $agentOrError = $this->resolveAgentForScene($scene);
            if ($agentOrError instanceof JsonResponse) {
                return $this->finalizeResponse($agentOrError);
            }

            $runtimeSettings = $this->resolveRuntimeSettings($adminUser);
            if ($runtimeSettings instanceof JsonResponse) {
                return $this->finalizeResponse($runtimeSettings);
            }

            $this->applyUserSettingsToAgent($agentOrError, $runtimeSettings);
            $this->setupConversation($agentOrError, $validated['conversation_id'] ?? null, $adminUser, $scene, $forceNew);

            $response = $handler($agentOrError, $validated, $adminUser, $runtimeSettings);

            $this->metricsCollector?->recordResponse($response);
            if ($span !== null) {
                $this->tracer?->endSpan($span);
            }

            return $this->finalizeResponse($response, function () use ($adminUser, $scene, $validated, $agentOrError, $requestId): void {
                // 流式响应在 middleware 里才创建 conversation，必须在 stream 结束后再绑定 scene
                $this->setConversationScene($agentOrError, $scene);

                $this->promotePendingConfirmationConversation(
                    $adminUser,
                    $scene,
                    $validated,
                    $agentOrError->currentConversation()
                );

                Log::info('AI chat request completed', [
                    'request_id'      => $requestId,
                    'scene'           => $scene,
                    'conversation_id' => $agentOrError->currentConversation(),
                ]);
            }, $agentOrError);
        } catch (\Throwable $e) {
            if (isset($span) && $span !== null) {
                $this->tracer?->recordException($span, $e);
                $this->tracer?->endSpan($span);
            }

            report($e);

            Log::error('AI chat request failed', [
                'request_id' => $requestId,
                'error'      => $e->getMessage(),
                'exception'  => get_class($e),
            ]);

            return $this->finalizeResponse($this->jsonError('INTERNAL_ERROR', '处理请求时发生错误', 500));
        }
    }

    /**
     * 统一收尾响应：
     * - 流式响应：补齐 complete 事件与 [DONE]。
     * - 普通响应：执行 afterResponse 回调并清理上下文。
     */
    private function finalizeResponse(
        JsonResponse|StreamableAgentResponse|Response $response,
        ?callable $afterResponse = null,
        ?Agent $agent = null
    ): JsonResponse|Response {
        $requestId = (string) ($this->toolExecutionContext->get('request_id') ?? '');

        if ($response instanceof StreamableAgentResponse) {
            $capturedConversationId = null;

            $response->then(function ($streamedResponse) use ($afterResponse, &$capturedConversationId, $agent): void {
                $capturedConversationId = $streamedResponse->conversationId
                    ?? $agent?->currentConversation()
                    ?? null;

                try {
                    if ($afterResponse !== null) {
                        $afterResponse();
                    }
                } finally {
                    $this->toolExecutionContext->clear();
                }
            });

            return response()->stream(function () use ($response, &$capturedConversationId, $agent, $requestId): \Generator {
                try {
                    $eventTypes                = [];
                    $preRenderedMessageContent = null;
                    foreach ($response as $event) {
                        $eventArray   = method_exists($event, 'toArray') ? $event->toArray() : [];
                        $eventType    = $eventArray['type'] ?? 'unknown';
                        $eventTypes[] = $eventType;

                        if ($eventType === 'tool_result') {
                            $eventArray = $this->enrichAgentStreamToolResultEvent($eventArray);
                            $candidate  = $eventArray['message_content'] ?? null;
                            if ($this->isPreRenderedHtmlMessageContent($candidate)) {
                                $preRenderedMessageContent = $candidate;
                            }
                            yield 'data: ' . json_encode($eventArray, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                            continue;
                        }

                        yield 'data: ' . ((string) $event) . "\n\n";
                    }

                    if ($preRenderedMessageContent === null && $response->events->isNotEmpty()) {
                        $preRenderedMessageContent = $this->resolvePreRenderedMessageContentFromStreamEvents($response->events);
                    }

                    \Illuminate\Support\Facades\Log::info('Stream events for request', [
                        'request_id'      => $requestId,
                        'eventTypes'      => $eventTypes,
                        'conversationId'  => $response->conversationId ?? $capturedConversationId ?? $agent?->currentConversation(),
                        'finalTextLength' => strlen($response->text ?? ''),
                    ]);

                    // 在 [DONE] 之前发送 complete 事件，包含 conversation_id
                    // 尝试多种来源获取 conversation_id
                    $conversationId = $response->conversationId
                        ?? $capturedConversationId
                        ?? $agent?->currentConversation()
                        ?? null;

                    $this->bindConversationScene(
                        $conversationId,
                        (string) ($this->toolExecutionContext->get('scene') ?? '')
                    );

                    // 始终发送 complete 事件，确保前端能收到 conversation_id
                    $scene           = (string) ($this->toolExecutionContext->get('scene') ?? '');
                    $userMessage     = (string) ($this->toolExecutionContext->get('user_message') ?? '');
                    $completePayload = json_encode(
                        $this->buildAgentStreamCompletePayload(
                            conversationId: $conversationId,
                            scene: $scene,
                            userMessage: $userMessage,
                            responseText: (string) ($response->text ?? ''),
                            preRenderedMessageContent: $preRenderedMessageContent,
                            source: 'stream_finalize',
                            requestId: $requestId,
                        ),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );

                    yield 'data: ' . $completePayload . "\n\n";
                } catch (\Throwable $e) {
                    report($e);

                    // 即使发生异常，也要确保 complete 事件被发送，否则前端可能丢失 conversation_id
                    $conversationId = $capturedConversationId
                        ?? $agent?->currentConversation()
                        ?? null;

                    $scene                     = (string) ($this->toolExecutionContext->get('scene') ?? '');
                    $userMessage               = (string) ($this->toolExecutionContext->get('user_message') ?? '');
                    $preRenderedMessageContent = $response->events->isNotEmpty()
                        ? $this->resolvePreRenderedMessageContentFromStreamEvents($response->events)
                        : null;
                    $completePayload = json_encode(
                        $this->buildAgentStreamCompletePayload(
                            conversationId: $conversationId,
                            scene: $scene,
                            userMessage: $userMessage,
                            responseText: (string) ($response->text ?? ''),
                            preRenderedMessageContent: $preRenderedMessageContent,
                            source: 'stream_finalize_error',
                            requestId: $requestId,
                            error: true,
                        ),
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );

                    yield 'data: ' . $completePayload . "\n\n";

                    $message = $this->resolveStreamingErrorMessage($e);
                    $payload = json_encode([
                        'type'  => 'text_delta',
                        'delta' => $message,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    if (is_string($payload)) {
                        yield 'data: ' . $payload . "\n\n";
                    } else {
                        yield 'data: ' . $message . "\n\n";
                    }
                } finally {
                    yield "data: [DONE]\n\n";
                    $this->toolExecutionContext->clear();
                }
            }, 200, ['Content-Type' => 'text/event-stream']);
        }

        try {
            if ($afterResponse !== null) {
                $afterResponse();
            }
        } finally {
            $this->toolExecutionContext->clear();
        }

        return $response;
    }

    /**
     * 将底层异常翻译为可读的流式错误提示。
     */
    private function resolveStreamingErrorMessage(\Throwable $e): string
    {
        if ($e instanceof RequestException && $e->response?->status() === 401) {
            return 'AI 接口认证失败，请检查 API 密钥是否正确、是否已生效，并确认该密钥属于当前选择的 AI 提供商。';
        }

        if ($e instanceof RequestException && $e->response?->status() === 404) {
            $provider = trim((string) system_setting('base.ai_provider', ''));
            $endpoint = trim((string) config("ai.providers.{$provider}.url", ''));

            if (str_contains($endpoint, 'dashscope.aliyuncs.com')) {
                return '当前通义千问接口地址不兼容流式聊天，请将通义千问接口地址改为 https://dashscope.aliyuncs.com/compatible-mode/v1 后重试。';
            }

            return '当前 AI 接口地址不兼容流式聊天，请检查是否填写了 OpenAI 兼容的 API 地址后再重试。';
        }

        return 'AI 服务暂时不可用，请稍后重试。';
    }

    /**
     * 将当前 scene 回写到会话记录，保证历史分类正确。
     */
    private function setConversationScene(Agent $agent, string $scene): void
    {
        $this->bindConversationScene($agent->currentConversation(), $scene);
    }

    /**
     * 绑定会话 scene（仅当 scene 尚未写入时更新）。
     */
    protected function bindConversationScene(?string $conversationId, string $scene): void
    {
        $conversationId = trim((string) ($conversationId ?? ''));
        $scene          = trim($scene);
        if ($conversationId === '' || $scene === '') {
            return;
        }

        AgentConversation::query()
            ->where('id', $conversationId)
            ->where(function ($query): void {
                $query->whereNull('scene')->orWhere('scene', '');
            })
            ->update(['scene' => $scene]);
    }

    /**
     * 解析当前用户运行时 AI 设置（provider/model/回复长度）。
     */
    private function resolveRuntimeSettings(AdminUser $user): array|JsonResponse
    {
        $provider = trim((string) system_setting('base.ai_provider', ''));
        if ($provider === '') {
            return $this->jsonError('AI_PROVIDER_NOT_CONFIGURED', '请先在后台系统设置中选择 AI 提供商', 422);
        }

        $model = trim((string) system_setting('base.ai_model', ''));
        if ($model === '') {
            return $this->jsonError('AI_MODEL_NOT_CONFIGURED', '请先在后台系统设置中选择 AI 模型', 422);
        }

        $userSettings = $this->userSettingService->getUserSettings($user->id, 'admin');

        return [
            'aiProvider'     => $provider,
            'aiModel'        => $this->providerConfigService->normalizeProviderModel($provider, $model),
            'responseLength' => $userSettings['responseLength'] ?? 'balanced',
        ];
    }

    /**
     * 将用户偏好和场景规则注入到 Agent 指令前缀。
     */
    private function applyUserSettingsToAgent(Agent $agent, array $settings): void
    {
        if (! $agent instanceof BaseAgent) {
            return;
        }

        $prefixes = [];

        // 核心规则：对管理类 Agent 强制简洁回答（小模型也能看到的最前面位置）
        $scene = method_exists($agent, 'getScene') ? $agent->getScene() : '';
        if (in_array($scene, ['admin', 'product-catalog'], true)) {
            $prefixes[] = '【绝对禁止】永远不要在回复中输出JSON、大括号{}、方括号[]或任何编程数据结构。工具返回的JSON是供你理解数据的，不是给用户看的。你必须用中文自然语言+Markdown格式向用户呈现信息。例如：工具返回{data:{name:"蓝牙耳机",price:"99"}}时，你应该回复"商品名称：蓝牙耳机\\n价格：¥99"，而不是输出{data:{...}}。';
            $prefixes[] = '【强制工具调用】查询商品任何字段（标题/描述/价格/库存等）时，必须调用 product_detail 工具获取最新数据，禁止从对话历史推断字段值或复用旧结果。但商品ID等标识符可以从对话历史提取——当用户之前查询或提到了某个商品ID，后续操作（优化/更新等）应自动使用该ID，无需用户重复提供。字段映射：标题→fields=name，描述→fields=description，价格→fields=price，库存→fields=quantity。';
            $prefixes[] = '【商品详情展示】调用 product_detail 后，前端会自动渲染商品卡片 UI，你无需再用 Markdown 逐条列出商品 ID/名称/价格/库存等字段；仅在工具失败或未调用工具时才用自然语言说明。';
        }
        if ($scene === 'product-catalog') {
            $prefixes[] = '【查询场景硬性规则】当用户本轮意图是查询（如“商品详情/当前描述/库存/价格/状态”）时，只能返回查询结果本身，禁止追加优化建议、诊断结论、行动指令。严禁输出“已为您准备就绪的优化方案”“核心问题诊断”“你只需一句指令”“确认更新描述”“Clarity版/Conversion版/SEO版”等话术。仅当用户明确要求“优化/改写/润色/重写/生成方案”时，才允许进入优化内容。';
        }

        if ($settings['responseLength'] !== 'balanced') {
            $prefixes[] = match ($settings['responseLength']) {
                'concise'  => '【回复风格要求】请保持回复简洁，只列出要点，不要展开详细说明。',
                'detailed' => '【回复风格要求】请详细展开回答，包含背景说明、具体示例和操作步骤。',
                default    => '',
            };
        }

        $prefixes[] = $this->ai->buildAgentToolInstructions($agent);
        $prefixes   = array_values(array_filter($prefixes, static fn (string $value): bool => $value !== ''));

        if ($prefixes !== []) {
            $agent->setInstructionsPrefix(implode("\n\n", $prefixes));
        }
    }

    /**
     * 校验当前用户是否有权访问目标 scene。
     */
    private function ensureSceneAccess(AdminUser $adminUser, string $scene): ?JsonResponse
    {
        $checker = $this->permissionChecker ?? app(AiPermissionChecker::class);

        try {
            $checker->requireAgentAccess($adminUser, $scene);
        } catch (\RuntimeException $e) {
            return $this->jsonError('FORBIDDEN', $e->getMessage(), 403);
        }

        return null;
    }

    /**
     * 根据 scene 获取对应 Agent，包含无效场景保护。
     */
    private function resolveAgentForScene(string $scene): Agent|JsonResponse
    {
        if (! $this->ai->hasAgent($scene)) {
            return $this->jsonError('INVALID_SCENE', '未知的场景类型', 400);
        }

        return $this->ai->agent($scene);
    }

    /**
     * 建立/恢复对话上下文。
     */
    private function setupConversation(Agent $agent, ?string $conversationId, mixed $user, string $scene, bool $forceNew = false): void
    {
        Log::info('setupConversation called', [
            'conversationId' => $conversationId,
            'scene'          => $scene,
            'forceNew'       => $forceNew,
            'hasUserId'      => $user !== null,
        ]);

        if ($forceNew) {
            $agent->forUser($user);

            return;
        }

        if ($conversationId) {
            if (! $this->conversationMatchesScene($conversationId, $scene, $user)) {
                $agent->forUser($user);

                return;
            }

            $agent->continue($conversationId, $user);

            return;
        }

        $sceneConversationId = $this->latestConversationIdForScene($user, $scene);
        if (
            $sceneConversationId !== null
            && $this->conversationMatchesScene($sceneConversationId, $scene, $user)
        ) {
            $agent->continue($sceneConversationId, $user);

            return;
        }

        // 没有已有对话，创建新对话
        $agent->forUser($user);
    }

    /**
     * Prompt 安全检测（注入攻击扫描）。
     */
    private function checkPromptSecurity(array $validated, AdminUser $adminUser): ?JsonResponse
    {
        $message = trim((string) ($validated['message'] ?? ''));
        if ($message === '') {
            return null;
        }

        if (! config('ai.security.injection_detection', true)) {
            return null;
        }

        $assessment = $this->injectionDetector->scan($message);
        if (! $assessment->hasThreats()) {
            return null;
        }

        $highestSeverity = $assessment->getHighestSeverity();
        $this->auditLogger?->logSecurityEvent([
            'action'        => 'prompt_injection_detected',
            'resource_type' => 'ai_chat',
            'resource_id'   => $adminUser->id,
            'params'        => [
                'severity'     => $highestSeverity,
                'threat_count' => $assessment->getThreatCount(),
                'threats'      => $assessment->getThreats(),
                'input_length' => strlen($message),
            ],
            'status'        => 'blocked',
        ]);

        if ($highestSeverity === 'critical') {
            Log::warning('AI Prompt Injection Blocked', [
                'user_id'  => $adminUser->id,
                'severity' => $highestSeverity,
                'threats'  => $assessment->getThreats(),
            ]);

            $blockMessage   = '您的输入包含不安全的指令，已被系统拦截。如有疑问，请联系管理员。';
            $conversationId = $this->persistChatExchange(
                $adminUser,
                $validated,
                $message,
                $blockMessage,
                ['source' => 'security_block', 'severity' => 'critical']
            );

            $response = $this->jsonError(
                'PROMPT_INJECTION_DETECTED',
                $blockMessage,
                400
            );
            $payload = $response->getData(true);
            if (is_array($payload)) {
                $payload['conversation_id'] = $conversationId;

                return response()->json($payload, 400);
            }

            return $response;
        }

        if ($highestSeverity === 'high') {
            Log::warning('AI Prompt Injection Warning', [
                'user_id'  => $adminUser->id,
                'severity' => $highestSeverity,
                'threats'  => $assessment->getThreats(),
            ]);
        }

        Log::debug('AI Prompt Injection Info', [
            'user_id'  => $adminUser->id,
            'severity' => $highestSeverity,
            'threats'  => $assessment->getThreats(),
        ]);

        return null;
    }
}
