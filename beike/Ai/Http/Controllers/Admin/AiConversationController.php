<?php

namespace Beike\Ai\Http\Controllers\Admin;

use App\AgentConversationMessage;
use Beike\Admin\Http\Requests\SendMessageRequest;
use Beike\Ai\Http\Controllers\Admin\Concerns\AiConversationChatFlowConcern;
use Beike\Ai\Http\Controllers\Admin\Concerns\AiConversationConfirmationConcern;
use Beike\Ai\Http\Controllers\Admin\Concerns\AiConversationDirectToolConcern;
use Beike\Ai\Http\Controllers\Admin\Concerns\AiConversationIntentGuardConcern;
use Beike\Ai\Http\Controllers\Admin\Concerns\AiConversationMessageContentConcern;
use Beike\Ai\Http\Controllers\Admin\Concerns\AiConversationSceneConcern;
use Beike\Ai\Http\Controllers\Admin\Concerns\AiConversationSessionHistoryConcern;
use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\AiProviderConfigService;
use Beike\Ai\Services\AiSessionService;
use Beike\Ai\Services\AiUserSettingService;
use Beike\Ai\Services\Metric\MetricsCollector;
use Beike\Ai\Services\PendingToolConfirmationService;
use Beike\Ai\Services\Quota\QuotaManager;
use Beike\Ai\Services\Rendering\MessageBuilder;
use Beike\Ai\Services\Security\AuditLogger;
use Beike\Ai\Services\Security\PromptInjectionDetector;
use Beike\Ai\Services\Tracing\Tracer;
use Beike\Ai\Support\AiPermissionChecker;
use Beike\Ai\Support\ToolExecutionContext;
use Beike\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Laravel\Ai\Contracts\Agent;
use Symfony\Component\HttpFoundation\Response;

/**
 * AI 会话控制器（管理后台）。
 *
 * 重构说明：
 * - 主控制器只保留入口方法和依赖注入。
 * - 具体业务逻辑按职责拆到 Concerns traits，便于维护和定位问题。
 */
class AiConversationController extends AbstractAiAdminController
{
    /**
     * 聊天主流程：鉴权、上下文、Agent 调用、流式收尾。
     */
    use AiConversationChatFlowConcern;

    /**
     * 待确认操作：确认/取消/执行等流程。
     */
    use AiConversationConfirmationConcern;

    /**
     * 直连工具调用时的会话补齐和消息落库。
     */
    use AiConversationDirectToolConcern;

    /**
     * 意图守卫：查询/写入路由保护和字段推断。
     */
    use AiConversationIntentGuardConcern;

    /**
     * 消息内容结构化封装（type/content/meta）。
     */
    use AiConversationMessageContentConcern;

    /**
     * 场景名称标准化：UI 场景键 ↔ Agent 场景名。
     */
    use AiConversationSceneConcern;

    /**
     * 会话历史与列表查询接口。
     */
    use AiConversationSessionHistoryConcern;

    /**
     * 依赖注入：AI 服务、会话服务、安全与观测能力。
     */
    public function __construct(
        private AiExtensionService $ai,
        private AiPermissionChecker $permissionChecker,
        private AiProviderConfigService $providerConfigService,
        private AiSessionService $sessionService,
        private AiUserSettingService $userSettingService,
        private PromptInjectionDetector $injectionDetector,
        private PendingToolConfirmationService $pendingConfirmationService,
        private MessageBuilder $messageBuilder,
        private ToolExecutionContext $toolExecutionContext,
        private ?AuditLogger $auditLogger = null,
        private ?QuotaManager $quotaManager = null,
        private ?Tracer $tracer = null,
        private ?MetricsCollector $metricsCollector = null,
    ) {}

    /**
     * 流式发送消息（SSE）。
     *
     * 说明：
     * - 先走意图识别与守卫，命中高置信工具时直接返回工具结果流。
     * - 否则回退到 Agent 标准流式输出。
     */
    public function streamMessage(SendMessageRequest $request): Response|JsonResponse
    {
        $this->logLegacyRouteUsage($request);

        return $this->handleChatRequest(
            $request,
            function (Agent $agent, array $validated, ?AdminUser $adminUser, array $userSettings = []) {
                $intentClassifier = app(\Beike\Ai\Services\Intent\IntentClassifier::class);
                $conversationId   = $this->ensureConversationForDirectTool($validated, $adminUser, $agent);
                $agentScene       = (string) ($validated['scene'] ?? 'admin');

                // 获取对话历史用于意图识别
                $messages = [];
                if ($conversationId !== null && $conversationId !== '') {
                    $messages = AgentConversationMessage::query()
                        ->where('conversation_id', $conversationId)
                        ->orderBy('created_at', 'asc')
                        ->get()
                        ->map(fn ($msg) => [
                            'role'    => $msg->role,
                            'content' => $msg->content,
                        ])
                        ->toArray();
                }

                // 规则守卫优先：如「4 商品详情」不依赖 LLM 分类，避免 classify 异常时回退 Agent 输出 Markdown
                $guardOnlyIntent = $this->buildGuardOnlyIntentResult((string) ($validated['message'] ?? ''), $messages);
                if ($guardDirectResponse = $this->buildDirectToolRouteResponse(
                    $guardOnlyIntent,
                    $conversationId,
                    $adminUser,
                    $validated,
                    asStream: true
                )) {
                    return $guardDirectResponse;
                }

                try {
                    $intentResult = $intentClassifier->classify(
                        $validated['message'],
                        [
                            'history' => $messages,
                            'scene'   => $agentScene,
                        ]
                    );
                    $intentResult = $this->applyIntentToolGuard($intentResult, $validated['message'] ?? '', $messages);

                    // 高置信度 → 直接返回 SSE 格式的工具结果
                    if ($directResponse = $this->buildDirectToolRouteResponse(
                        $intentResult,
                        $conversationId,
                        $adminUser,
                        $validated,
                        asStream: true
                    )) {
                        return $directResponse;
                    }

                    // 中置信度 → 返回 SSE 格式的确认请求
                    if ($intentResult->requiresConfirmation()) {
                        return response()->stream(function () use ($intentResult) {
                            yield 'data: ' . json_encode([
                                'type'    => 'confirmation',
                                'intent'  => $intentResult->toArray(),
                                'message' => '请确认您的意图',
                                'content' => [
                                    'message' => '请确认您的意图',
                                    'intent'  => $intentResult->toArray(),
                                ],
                                'message_content' => $this->buildMessageContent(
                                    type: 'confirmation',
                                    content: ['message' => '请确认您的意图', 'intent' => $intentResult->toArray()],
                                    meta: ['source' => 'intent_classifier']
                                ),
                                'meta' => [
                                    'source' => 'intent_classifier',
                                ],
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                            yield 'data: ' . json_encode([
                                'type'            => 'complete',
                                'conversation_id' => null,
                                'text'            => '',
                                'content'         => '',
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";

                            yield "data: [DONE]\n\n";
                        }, 200, ['Content-Type' => 'text/event-stream']);
                    }

                    // 低置信度 → 设置意图上下文后调用 Agent
                    if ($agent instanceof \Beike\Ai\Services\Agent\Agents\BaseAgent) {
                        $agent->setIntentContext($intentResult->toArray());
                    }
                } catch (\Throwable $e) {
                    report($e);
                    // 发生异常时回退到普通 Agent 调用
                }

                $streamable = $agent->stream(
                    $validated['message'],
                    provider: $userSettings['aiProvider'] ?? null,
                    model: $userSettings['aiModel']       ?? null
                );

                if ($convId = $agent->currentConversation()) {
                    $streamable->withinConversation($convId, $adminUser);
                }

                return $streamable;
            }
        );
    }

    /**
     * 非流式发送消息（JSON）。
     *
     * 说明：
     * - 与 streamMessage 共享同一套请求编排和安全校验。
     * - 返回一次性 JSON 结果，适合同步请求场景。
     */
    public function sendMessage(SendMessageRequest $request): JsonResponse
    {
        $this->logLegacyRouteUsage($request);

        return $this->handleChatRequest(
            $request,
            function (Agent $agent, array $validated, ?AdminUser $adminUser, array $userSettings = []): JsonResponse {
                try {
                    // Intent 识别 - 高置信度直接路由到工具
                    $intentClassifier = app(\Beike\Ai\Services\Intent\IntentClassifier::class);
                    $conversationId   = $this->ensureConversationForDirectTool($validated, $adminUser, $agent);
                    $agentScene       = (string) ($validated['scene'] ?? 'admin');

                    // 获取对话历史用于意图识别
                    $messages = [];
                    if ($conversationId !== null && $conversationId !== '') {
                        $messages = AgentConversationMessage::query()
                            ->where('conversation_id', $conversationId)
                            ->orderBy('created_at', 'asc')
                            ->get()
                            ->map(fn ($msg) => [
                                'role'    => $msg->role,
                                'content' => $msg->content,
                            ])
                            ->toArray();
                    }

                    $guardOnlyIntent = $this->buildGuardOnlyIntentResult((string) ($validated['message'] ?? ''), $messages);
                    if ($guardDirectResponse = $this->buildDirectToolRouteResponse(
                        $guardOnlyIntent,
                        $conversationId,
                        $adminUser,
                        $validated,
                        asStream: false
                    )) {
                        return $guardDirectResponse;
                    }

                    $intentResult = $intentClassifier->classify(
                        $validated['message'],
                        [
                            'history' => $messages,
                            'scene'   => $agentScene,
                        ]
                    );
                    $intentResult = $this->applyIntentToolGuard($intentResult, $validated['message'] ?? '', $messages);

                    if ($directResponse = $this->buildDirectToolRouteResponse(
                        $intentResult,
                        $conversationId,
                        $adminUser,
                        $validated,
                        asStream: false
                    )) {
                        return $directResponse;
                    }

                    if ($intentResult->requiresConfirmation()) {
                        return response()->json([
                            'success' => true,
                            'type'    => 'confirmation',
                            'intent'  => $intentResult->toArray(),
                            'message' => '请确认您的意图',
                            'content' => [
                                'message' => '请确认您的意图',
                                'intent'  => $intentResult->toArray(),
                            ],
                            'message_content' => $this->buildMessageContent(
                                type: 'confirmation',
                                content: ['message' => '请确认您的意图', 'intent' => $intentResult->toArray()],
                                meta: ['source' => 'intent_classifier']
                            ),
                            'meta'    => ['source' => 'intent_classifier'],
                        ]);
                    }

                    // 设置意图上下文（帮助 Agent 理解已识别的意图，避免重复推理）
                    if ($intentResult->shouldAsk() && $agent instanceof \Beike\Ai\Services\Agent\Agents\BaseAgent) {
                        $agent->setIntentContext($intentResult->toArray());
                    }

                    $response = $agent->prompt(
                        $validated['message'],
                        provider: $userSettings['aiProvider'] ?? null,
                        model: $userSettings['aiModel']       ?? null
                    );
                } catch (\Throwable $e) {
                    report($e);

                    return $this->jsonError('AI_SERVICE_ERROR', 'AI 服务暂时不可用，请稍后重试', 503);
                }

                if ($confirmation = $this->extractConfirmationFromToolResults($response->toolResults ?? collect())) {
                    $confirmationPayload = [
                        'confirmation_id' => $confirmation['confirmation_id'] ?? null,
                        'tool_name'       => $confirmation['tool_name']       ?? null,
                        'arguments'       => $confirmation['arguments']       ?? [],
                        'ui'              => $confirmation['ui']              ?? [],
                    ];

                    return response()->json([
                        'success'               => true,
                        'message'               => $confirmation['confirmation_message'],
                        'confirmation_required' => true,
                        'confirmation_payload'  => $confirmationPayload,
                        'confirmation_ui'       => $confirmation['ui'] ?? [],
                        'conversation_id'       => $agent->currentConversation(),
                        'type'                  => 'confirmation',
                        'content'               => [
                            'message' => $confirmation['confirmation_message'],
                            ...$confirmationPayload,
                        ],
                        'message_content'       => $this->buildMessageContent(
                            type: 'confirmation',
                            content: [
                                'message' => $confirmation['confirmation_message'],
                                ...$confirmationPayload,
                            ],
                            meta: ['source' => 'tool_result']
                        ),
                        'meta'                  => ['source' => 'tool_result'],
                    ]);
                }

                $presentation = $this->buildAgentPromptResponsePresentation(
                    scene: (string) ($validated['scene'] ?? ''),
                    userMessage: (string) ($validated['message'] ?? ''),
                    responseText: (string) $response,
                    toolResults: $response->toolResults ?? collect(),
                );

                return response()->json([
                    'success'         => true,
                    'message'         => $presentation['text'],
                    'conversation_id' => $agent->currentConversation(),
                    'type'            => $presentation['type'],
                    'content'         => $presentation['text'],
                    'message_content' => $presentation['message_content'],
                    'meta'            => ['source' => 'agent_prompt'],
                ]);
            }
        );
    }
}
