<?php

namespace Beike\Ai\Services\Gateway;

use Generator;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Gateway\Gateway;
use Laravel\Ai\Contracts\Providers\AudioProvider;
use Laravel\Ai\Contracts\Providers\EmbeddingProvider;
use Laravel\Ai\Contracts\Providers\ImageProvider;
use Laravel\Ai\Contracts\Providers\TextProvider;
use Laravel\Ai\Contracts\Providers\TranscriptionProvider;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Gateway\Concerns\HandlesRateLimiting;
use Laravel\Ai\Gateway\Concerns\InvokesTools;
use Laravel\Ai\Gateway\Concerns\ParsesServerSentEvents;
use Laravel\Ai\Gateway\TextGenerationOptions;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\MessageRole;
use Laravel\Ai\Messages\ToolResultMessage;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\ObjectSchema;
use Laravel\Ai\Providers\Provider;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Step;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Responses\Data\ToolResult;
use Laravel\Ai\Responses\Data\Usage;
use Laravel\Ai\Responses\TextResponse;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Laravel\Ai\Streaming\Events\StreamStart;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall as ToolCallEvent;
use Laravel\Ai\Streaming\Events\ToolResult as ToolResultEvent;

/**
 * OpenAI 兼容 Gateway（Chat Completions API）
 *
 * 原始 OpenAiGateway 使用 OpenAI Responses API（/responses 端点），
 * 但通义千问、智谱、Kimi 等 OpenAI 兼容 API 只支持 Chat Completions API
 * （/chat/completions 端点），且不支持 strict 参数。
 * 本 Gateway 使用 Chat Completions API 格式，兼容所有 OpenAI 兼容 API。
 */
class OpenAiCompatibleGateway implements Gateway
{
    use HandlesRateLimiting;
    use InvokesTools;
    use ParsesServerSentEvents;

    public function __construct(protected Dispatcher $events)
    {
        $this->initializeToolCallbacks();
    }

    /**
     * {@inheritdoc}
     */
    public function generateText(
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages = [],
        array $tools = [],
        ?array $schema = null,
        ?TextGenerationOptions $options = null,
        ?int $timeout = null,
    ): TextResponse {
        $body = $this->buildChatCompletionsRequestBody(
            $model, $instructions, $messages, $tools, $schema, $provider, $options,
        );

        $response = $this->withRateLimitHandling(
            $provider->name(),
            fn () => $this->client($provider, $timeout)->post('chat/completions', $body),
        );

        $data = $response->json();

        $this->validateResponse($data);

        return $this->parseResponse($data, $provider, filled($schema), $tools, $schema, $options, $instructions);
    }

    /**
     * {@inheritdoc}
     */
    public function streamText(
        string $invocationId,
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages = [],
        array $tools = [],
        ?array $schema = null,
        ?TextGenerationOptions $options = null,
        ?int $timeout = null,
    ): Generator {
        $body = $this->buildChatCompletionsRequestBody(
            $model, $instructions, $messages, $tools, $schema, $provider, $options, stream: true,
        );

        $response = $this->withRateLimitHandling(
            $provider->name(),
            fn () => $this->client($provider, $timeout)
                ->withOptions(['stream' => true])
                ->post('chat/completions', $body),
        );

        $streamBody = $response->getBody();

        // 尝试 SSE 流式解析
        $messageId          = $this->generateEventId();
        $streamStartEmitted = false;
        $currentText        = '';
        $pendingToolCalls   = [];
        $usage              = null;
        $hasSseData         = false;

        foreach ($this->parseServerSentEvents($streamBody) as $data) {
            $hasSseData = true;

            // Chat Completions chunk: {"choices":[{"delta":{"content":"..."}}]}
            $choice = $data['choices'][0] ?? null;
            if ($choice === null) {
                continue;
            }

            $delta        = $choice['delta']                ?? [];
            $finishReason = $choice['finish_reason'] ?? null;

            // 处理文本增量
            $textDelta = $delta['content'] ?? null;
            if ($textDelta !== null && $textDelta !== '') {
                if (! $streamStartEmitted) {
                    $streamStartEmitted = true;

                    yield (new StreamStart(
                        $this->generateEventId(),
                        $provider->name(),
                        $data['model'] ?? $model,
                        time(),
                    ))->withInvocationId($invocationId);
                }

                $currentText .= $textDelta;

                yield (new TextDelta(
                    $this->generateEventId(),
                    $messageId,
                    $textDelta,
                    time(),
                ))->withInvocationId($invocationId);
            }

            // 收集流式工具调用
            if (isset($delta['tool_calls'])) {
                foreach ($delta['tool_calls'] as $toolCallDelta) {
                    $index = $toolCallDelta['index'] ?? count($pendingToolCalls);

                    if (! isset($pendingToolCalls[$index])) {
                        $pendingToolCalls[$index] = [
                            'id'        => $toolCallDelta['id'] ?? '',
                            'name'      => '',
                            'arguments' => '',
                        ];
                    }

                    if (isset($toolCallDelta['function']['name'])) {
                        $pendingToolCalls[$index]['name'] = $toolCallDelta['function']['name'];
                    }

                    if (isset($toolCallDelta['function']['arguments'])) {
                        $pendingToolCalls[$index]['arguments'] .= $toolCallDelta['function']['arguments'];
                    }
                }
            }

            // 提取 usage（部分 API 在最后一个 chunk 中返回）
            if (isset($data['usage'])) {
                $usage = $this->extractUsage($data);
            }

            // 流结束
            if ($finishReason !== null) {
                break;
            }
        }

        if (! $hasSseData) {
            // 非 SSE 响应（某些 API 可能返回普通 JSON），降级为非流式解析
            $fullBody = $response->body();
            $data     = json_decode($fullBody, true) ?? [];

            if (isset($data['choices'])) {
                $choice = $data['choices'][0]         ?? [];
                $text   = $choice['message']['content'] ?? '';

                if ($text !== '') {
                    yield (new StreamStart(
                        $this->generateEventId(),
                        $provider->name(),
                        $data['model'] ?? $model,
                        time(),
                    ))->withInvocationId($invocationId);

                    yield (new TextDelta(
                        $this->generateEventId(),
                        $messageId,
                        $text,
                        time(),
                    ))->withInvocationId($invocationId);
                }
            }

            return;
        }

        // 处理流式工具调用：降级为非流式执行
        if (filled($pendingToolCalls)) {
            $mappedToolCalls = array_map(fn (array $tc) => new ToolCall(
                $tc['id'] ?: ('call_' . uniqid()),
                $tc['name'],
                json_decode($tc['arguments'] ?? '{}', true) ?? [],
            ), $pendingToolCalls);

            foreach ($mappedToolCalls as $toolCall) {
                yield (new ToolCallEvent(
                    $this->generateEventId(),
                    $toolCall,
                    time(),
                ))->withInvocationId($invocationId);
            }

            $toolResults = $this->executeToolCalls($mappedToolCalls, $tools);

            foreach ($toolResults as $toolResult) {
                yield (new ToolResultEvent(
                    $this->generateEventId(),
                    $toolResult,
                    true,
                    null,
                    time(),
                ))->withInvocationId($invocationId);
            }

            if ($toolResults !== []) {
                $continuationMessages   = $messages;
                $continuationMessages[] = new AssistantMessage($currentText, collect($mappedToolCalls));
                $continuationMessages[] = new ToolResultMessage(collect($toolResults));

                yield from $this->streamTextDeltasAfterToolResults(
                    $invocationId,
                    $provider,
                    $model,
                    $instructions,
                    $continuationMessages,
                    $tools,
                    $schema,
                    $options,
                    $timeout,
                    $messageId,
                    $streamStartEmitted,
                    $usage,
                );
            }
        }

        if ($streamStartEmitted) {
            yield (new StreamEnd(
                $this->generateEventId(),
                'stop',
                $usage ?? new Usage(0, 0),
                time(),
            ))->withInvocationId($invocationId);
        }
    }

    /**
     * 允许从 providerOptions 合并到请求体的 key 白名单。
     * 禁止 model / messages / tools / stream 等结构性字段被覆盖。
     */
    private const ALLOWED_PROVIDER_OPTIONS = [
        'think',             // Ollama
        'enable_thinking',   // 通义千问 Qwen
        'reasoning_effort',  // OpenAI o-series
        'top_p',
        'top_k',
        'frequency_penalty',
        'presence_penalty',
        'stop',
        'seed',
        'user',
        'logit_bias',
    ];

    /**
     * 合并 Agent 的 providerOptions（如通义 enable_thinking、Ollama think）。
     * 仅允许白名单内的 key，避免意外覆盖结构性字段。
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    protected function mergeAgentProviderOptions(
        array $body,
        TextProvider $provider,
        ?TextGenerationOptions $options,
    ): array {
        if ($options === null) {
            return $body;
        }

        $extra = $options->providerOptions($provider->name());

        if (! is_array($extra) || $extra === []) {
            return $body;
        }

        // 只保留白名单内的 key，忽略未知/结构性字段
        $extra = array_intersect_key($extra, array_flip(self::ALLOWED_PROVIDER_OPTIONS));

        if ($extra === []) {
            return $body;
        }

        return array_merge($body, $extra);
    }

    /**
     * 构建完整的 Chat Completions 请求体（含 providerOptions 合并，可选 stream）。
     *
     * @param  array<int, mixed>  $messages
     * @return array<string, mixed>
     */
    protected function buildChatCompletionsRequestBody(
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        TextProvider $provider,
        ?TextGenerationOptions $options = null,
        bool $stream = false,
    ): array {
        $body = $this->buildChatCompletionsBody(
            $model, $instructions, $messages, $tools, $schema, $options,
        );

        $body = $this->mergeAgentProviderOptions($body, $provider, $options);

        if ($stream) {
            $body['stream'] = true;
        }

        return $body;
    }

    /**
     * Build the request body for Chat Completions API.
     */
    protected function buildChatCompletionsBody(
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        ?TextGenerationOptions $options,
    ): array {
        $body = [
            'model'    => $model,
            'messages' => $this->mapMessages($messages, $instructions),
        ];

        if (filled($tools)) {
            $body['tool_choice'] = 'auto';
            $body['tools']       = $this->mapTools($tools);
        }

        if (! is_null($options?->maxTokens)) {
            $body['max_tokens'] = $options->maxTokens;
        }

        if (! is_null($options?->temperature)) {
            $body['temperature'] = $options->temperature;
        }

        return $body;
    }

    /**
     * Map messages to Chat Completions API format.
     */
    protected function mapMessages(array $messages, ?string $instructions = null): array
    {
        $result = [];

        if (filled($instructions)) {
            $result[] = [
                'role'    => 'system',
                'content' => $instructions,
            ];
        }

        // 限制历史消息数量，避免超出 API 的 token 限制
        // 保留最近的消息，丢弃最早的消息
        $maxMessages = 20;
        if (count($messages) > $maxMessages) {
            $messages = array_slice($messages, -$maxMessages);
        }

        foreach ($messages as $message) {
            $message = Message::tryFrom($message);

            match ($message->role) {
                MessageRole::User       => $this->mapUserMessage($message, $result),
                MessageRole::Assistant  => $this->mapAssistantMessage($message, $result),
                MessageRole::ToolResult => $this->mapToolResultMessage($message, $result),
            };
        }

        return $result;
    }

    /**
     * Map a user message to Chat Completions format.
     */
    protected function mapUserMessage(UserMessage|Message $message, array &$result): void
    {
        $content = $message->content ?? '';

        // 确保 content 是字符串，避免 400 错误
        if (! is_string($content)) {
            $content = is_array($content) ? json_encode($content, JSON_UNESCAPED_UNICODE) : (string) $content;
        }

        $result[] = [
            'role'    => 'user',
            'content' => $content,
        ];
    }

    /**
     * Map an assistant message to Chat Completions format.
     */
    protected function mapAssistantMessage(AssistantMessage|Message $message, array &$result): void
    {
        $content = $message->content ?? '';

        // 确保 content 是字符串，避免 400 错误
        if (! is_string($content)) {
            $content = is_array($content) ? json_encode($content, JSON_UNESCAPED_UNICODE) : (string) $content;
        }

        $entry = [
            'role'    => 'assistant',
            'content' => $content,
        ];

        if ($message instanceof AssistantMessage && $message->toolCalls->isNotEmpty()) {
            $entry['tool_calls'] = $message->toolCalls->map(fn ($toolCall) => [
                'id'       => $toolCall->id ?: ('call_' . uniqid()),
                'type'     => 'function',
                'function' => [
                    'name'      => $toolCall->name,
                    'arguments' => $this->encodeToolCallArguments($toolCall->arguments),
                ],
            ])->values()->all();
        }

        $result[] = $entry;
    }

    /**
     * Map a tool result message to Chat Completions format.
     */
    protected function mapToolResultMessage(ToolResultMessage|Message $message, array &$result): void
    {
        if (! $message instanceof ToolResultMessage) {
            return;
        }

        foreach ($message->toolResults as $toolResult) {
            $content = $this->serializeToolResultForModel($toolResult->result);

            // 确保 content 是字符串，避免 400 错误
            if (! is_string($content)) {
                $content = is_array($content) ? json_encode($content, JSON_UNESCAPED_UNICODE) : (string) $content;
            }

            $result[] = [
                'role'         => 'tool',
                'tool_call_id' => $toolResult->id,
                'content'      => $content,
            ];
        }
    }

    /**
     * Map tools to Chat Completions API function definitions.
     */
    protected function mapTools(array $tools): array
    {
        $mapped = [];

        foreach ($tools as $tool) {
            if ($tool instanceof Tool) {
                $mapped[] = $this->mapTool($tool);
            }
        }

        return $mapped;
    }

    /**
     * Map a single tool to Chat Completions function definition.
     */
    protected function mapTool(Tool $tool): array
    {
        $schema = $tool->schema(new JsonSchemaTypeFactory);

        $toolName = method_exists($tool, 'getToolName')
            ? (string) $tool->getToolName()
            : class_basename($tool);

        $definition = [
            'type'     => 'function',
            'function' => [
                'name'        => $toolName,
                'description' => (string) $tool->description(),
            ],
        ];

        if (filled($schema)) {
            $objectSchema = new ObjectSchema($schema);
            $schemaArray  = $objectSchema->toSchema();

            $definition['function']['parameters'] = [
                'type'       => 'object',
                'properties' => $schemaArray['properties'] ?? [],
                'required'   => $schemaArray['required']   ?? [],
            ];
        }

        return $definition;
    }

    /**
     * Validate the Chat Completions API response.
     */
    protected function validateResponse(array $data): void
    {
        if (! $data || isset($data['error'])) {
            $error = $data['error'] ?? [];

            throw new \Laravel\Ai\Exceptions\AiException(sprintf(
                'API Error: [%s] %s',
                $error['type']    ?? $error['code'] ?? 'unknown',
                $error['message'] ?? 'Unknown API error.',
            ));
        }
    }

    /**
     * Parse the Chat Completions API response.
     */
    protected function parseResponse(
        array $data,
        TextProvider $provider,
        bool $structured,
        array $tools = [],
        ?array $schema = null,
        ?TextGenerationOptions $options = null,
        ?string $instructions = null,
    ): TextResponse {
        return $this->processResponse(
            $data, $provider, $structured, $tools, $schema,
            new Collection, new Collection,
            maxSteps: $options?->maxSteps,
            instructions: $instructions,
            options: $options,
        );
    }

    /**
     * Process a single response, handling tool loops recursively.
     */
    protected function processResponse(
        array $data,
        TextProvider $provider,
        bool $structured,
        array $tools,
        ?array $schema,
        Collection $steps,
        Collection $messages,
        int $depth = 0,
        ?int $maxSteps = null,
        ?string $instructions = null,
        ?TextGenerationOptions $options = null,
    ): TextResponse {
        $choice  = $data['choices'][0] ?? [];
        $message = $choice['message'] ?? [];
        $model   = $data['model']       ?? '';

        $text            = $message['content']                 ?? '';
        $toolCallsData   = $message['tool_calls']     ?? [];
        $finishReasonStr = $choice['finish_reason'] ?? '';

        $finishReason = match ($finishReasonStr) {
            'stop'       => FinishReason::Stop,
            'tool_calls' => FinishReason::ToolCalls,
            'length'     => FinishReason::Length,
            default      => FinishReason::Unknown,
        };

        $usage = $this->extractUsage($data);

        // Map tool calls
        $mappedToolCalls = array_map(fn (array $tc) => new ToolCall(
            $tc['id']                                               ?? '',
            $tc['function']['name']                                 ?? '',
            json_decode($tc['function']['arguments'] ?? '{}', true) ?? [],
        ), $toolCallsData);

        $step = new Step(
            $text,
            $mappedToolCalls,
            [],
            $finishReason,
            $usage,
            new Meta($provider->name(), $model),
        );

        $steps->push($step);

        $assistantMessage = new AssistantMessage($text, collect($mappedToolCalls));
        $messages->push($assistantMessage);

        // Execute tool calls
        if ($finishReason === FinishReason::ToolCalls &&
            filled($mappedToolCalls)                  &&
            $steps->count() < ($maxSteps ?? count($tools) * 2)) {
            $toolResults = $this->executeToolCalls($mappedToolCalls, $tools);

            $steps->pop();
            $steps->push(new Step(
                $text,
                $mappedToolCalls,
                $toolResults,
                $finishReason,
                $usage,
                new Meta($provider->name(), $model),
            ));

            $toolResultMessage = new ToolResultMessage(collect($toolResults));
            $messages->push($toolResultMessage);

            return $this->continueWithToolResults(
                $model, $provider, $structured, $tools, $schema,
                $steps, $messages, $toolResults, $depth + 1, $maxSteps,
                $instructions, $options,
            );
        }

        // Build final response
        $allToolCalls   = $steps->flatMap(fn (Step $s) => $s->toolCalls);
        $allToolResults = $steps->flatMap(fn (Step $s) => $s->toolResults);

        if ($structured) {
            $structuredData = json_decode($text, true) ?? [];

            return (new \Laravel\Ai\Responses\StructuredTextResponse(
                $structuredData,
                $text,
                $this->combineUsage($steps),
                new Meta($provider->name(), $model),
            ))->withToolCallsAndResults(
                toolCalls: $allToolCalls,
                toolResults: $allToolResults,
            )->withSteps($steps);
        }

        return (new TextResponse(
            $text,
            $this->combineUsage($steps),
            new Meta($provider->name(), $model),
        ))->withMessages($messages)->withSteps($steps);
    }

    /**
     * 工具名匹配：优先注册名（order_query），兼容类名（OrderQueryTool）。
     *
     * Laravel AI 默认 InvokesTools::findTool 仅按 class_basename 匹配，
     * 与 mapTool() 使用的 getToolName() 不一致，会导致流式工具调用后无结果。
     */
    protected function findTool(string $name, array $tools): ?Tool
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        foreach ($tools as $tool) {
            if (! $tool instanceof Tool) {
                continue;
            }

            if (method_exists($tool, 'getToolName') && (string) $tool->getToolName() === $name) {
                return $tool;
            }

            if (class_basename($tool) === $name) {
                return $tool;
            }
        }

        return null;
    }

    /**
     * 工具执行后发起第二轮流式请求，产出基于工具结果的自然语言回复。
     *
     * @param array<int, Message> $messages
     */
    protected function streamTextDeltasAfterToolResults(
        string $invocationId,
        TextProvider $provider,
        string $model,
        ?string $instructions,
        array $messages,
        array $tools,
        ?array $schema,
        ?TextGenerationOptions $options,
        ?int $timeout,
        string $messageId,
        bool &$streamStartEmitted,
        ?Usage $usage,
    ): Generator {
        $body = $this->buildChatCompletionsRequestBody(
            $model, $instructions, $messages, $tools, $schema, $provider, $options, stream: true,
        );

        $response = $this->withRateLimitHandling(
            $provider->name(),
            fn () => $this->client($provider, $timeout)
                ->withOptions(['stream' => true])
                ->post('chat/completions', $body),
        );

        foreach ($this->parseServerSentEvents($response->getBody()) as $data) {
            $choice = $data['choices'][0] ?? null;
            if ($choice === null) {
                continue;
            }

            $delta     = $choice['delta']      ?? [];
            $textDelta = $delta['content'] ?? null;

            if ($textDelta === null || $textDelta === '') {
                if (isset($data['usage'])) {
                    $usage = $this->extractUsage($data);
                }

                continue;
            }

            if (! $streamStartEmitted) {
                $streamStartEmitted = true;

                yield (new StreamStart(
                    $this->generateEventId(),
                    $provider->name(),
                    $data['model'] ?? $model,
                    time(),
                ))->withInvocationId($invocationId);
            }

            yield (new TextDelta(
                $this->generateEventId(),
                $messageId,
                $textDelta,
                time(),
            ))->withInvocationId($invocationId);
        }
    }

    /**
     * Execute tool calls and return tool results.
     */
    protected function executeToolCalls(array $toolCalls, array $tools): array
    {
        $results = [];

        foreach ($toolCalls as $toolCall) {
            $tool = $this->findTool($toolCall->name, $tools);

            if ($tool === null) {
                continue;
            }

            $result = $this->executeTool($tool, $toolCall->arguments);

            $results[] = new ToolResult(
                $toolCall->id,
                $toolCall->name,
                $toolCall->arguments,
                $result,
            );
        }

        return $results;
    }

    /**
     * Continue the conversation with tool results.
     */
    protected function continueWithToolResults(
        string $model,
        TextProvider $provider,
        bool $structured,
        array $tools,
        ?array $schema,
        Collection $steps,
        Collection $messages,
        array $toolResults,
        int $depth,
        ?int $maxSteps,
        ?string $instructions = null,
        ?TextGenerationOptions $options = null,
    ): TextResponse {
        $body = $this->buildChatCompletionsRequestBody(
            $model,
            $instructions,
            $messages->all(),
            $tools,
            $schema,
            $provider,
            $options,
        );

        $response = $this->withRateLimitHandling(
            $provider->name(),
            fn () => $this->client($provider)->post('chat/completions', $body),
        );

        $data = $response->json();

        $this->validateResponse($data);

        return $this->processResponse(
            $data, $provider, $structured, $tools, $schema,
            $steps, $messages, $depth, $maxSteps, $instructions, $options,
        );
    }

    /**
     * Extract usage data from the Chat Completions response.
     */
    protected function extractUsage(array $data): Usage
    {
        $usage = $data['usage'] ?? [];

        return new Usage(
            $usage['prompt_tokens']     ?? 0,
            $usage['completion_tokens'] ?? 0,
        );
    }

    /**
     * Combine usage across all steps.
     */
    protected function combineUsage(Collection $steps): Usage
    {
        return $steps->reduce(
            fn (Usage $carry, Step $step) => $carry->add($step->usage),
            new Usage(0, 0),
        );
    }

    /**
     * Map internal message collection to Chat Completions API format.
     */
    protected function mapInternalMessages(Collection $messages): array
    {
        $result = [];

        foreach ($messages as $message) {
            if ($message instanceof AssistantMessage) {
                $entry = [
                    'role'    => 'assistant',
                    'content' => $message->content ?? '',
                ];

                if ($message->toolCalls->isNotEmpty()) {
                    $entry['tool_calls'] = $message->toolCalls->map(fn ($toolCall) => [
                        'id'       => $toolCall->id ?: ('call_' . uniqid()),
                        'type'     => 'function',
                        'function' => [
                            'name'      => $toolCall->name,
                            'arguments' => $this->encodeToolCallArguments($toolCall->arguments),
                        ],
                    ])->values()->all();
                }

                $result[] = $entry;
            } elseif ($message instanceof ToolResultMessage) {
                foreach ($message->toolResults as $toolResult) {
                    $result[] = [
                        'role'         => 'tool',
                        'tool_call_id' => $toolResult->id,
                        'content'      => $this->serializeToolResultForModel($toolResult->result),
                    ];
                }
            }
        }

        return $result;
    }

    /**
     * Get an HTTP client for the API.
     */
    protected function client(Provider $provider, ?int $timeout = null): PendingRequest
    {
        return Http::baseUrl($this->baseUrl($provider))
            ->withToken($provider->providerCredentials()['key'])
            ->timeout($timeout ?? 120)
            ->throw();
    }

    /**
     * DashScope 等 OpenAI 兼容 API 要求 function.arguments 为 JSON 对象字符串。
     * 空参数若编码为 "[]" 会触发 400 InvalidParameter。
     */
    protected function encodeToolCallArguments(mixed $arguments): string
    {
        if (is_string($arguments)) {
            $trimmed = trim($arguments);

            if ($trimmed === '' || $trimmed === '[]') {
                return '{}';
            }

            $decoded = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $this->encodeToolCallArguments($decoded);
            }

            return $trimmed;
        }

        if (! is_array($arguments) || $arguments === []) {
            return '{}';
        }

        $encoded = json_encode($arguments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return ($encoded !== false && $encoded !== '[]') ? $encoded : '{}';
    }

    /**
     * 工具结果里会同时包含“给模型理解的数据”和“给前端展示的 HTML”。
     * 继续对话时只把数据交给模型，避免模型把 HTML 富文本源码复述给用户。
     */
    protected function serializeToolResultForModel(mixed $result): string
    {
        $decoded = null;

        if (is_string($result)) {
            $trimmed = trim($result);
            if ($trimmed !== '' && (str_starts_with($trimmed, '{') || str_starts_with($trimmed, '['))) {
                $decoded = json_decode($trimmed, true);
            }
        } elseif (is_array($result)) {
            $decoded = $result;
        }

        if (! is_array($decoded)) {
            return is_string($result)
                ? $result
                : (json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
        }

        return json_encode(
            $this->removeRenderOnlyHtml($decoded),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ) ?: '';
    }

    private function removeRenderOnlyHtml(array $data): array
    {
        foreach ($data as $key => $value) {
            if ($key === 'html' && is_string($value)) {
                $data[$key] = '[前端展示用 HTML 已省略，请使用 data 字段回答用户]';

                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->removeRenderOnlyHtml($value);
            }
        }

        return $data;
    }

    /**
     * Generate a lowercase UUID v7 for use as a stream event ID.
     */
    protected function generateEventId(): string
    {
        return strtolower((string) Str::uuid7());
    }

    /**
     * Get the base URL for the API.
     */
    protected function baseUrl(Provider $provider): string
    {
        return rtrim($provider->additionalConfiguration()['url'] ?? 'https://api.openai.com/v1', '/');
    }

    /**
     * {@inheritdoc}
     */
    public function onToolInvocation(\Closure $invoking, \Closure $invoked): self
    {
        $this->invokingToolCallback = $invoking;
        $this->toolInvokedCallback  = $invoked;

        return $this;
    }

    // 以下方法为 Gateway 接口所需，暂不实现（图片/音频/嵌入/转录）

    public function generateImage(
        ImageProvider $provider,
        string $model,
        string $prompt,
        array $attachments = [],
        ?string $size = null,
        ?string $quality = null,
        ?int $timeout = null,
    ): \Laravel\Ai\Responses\ImageResponse {
        throw new \RuntimeException('Image generation is not supported by this gateway.');
    }

    public function generateAudio(
        AudioProvider $provider,
        string $model,
        string $text,
        string $voice,
        ?string $instructions = null,
        int $timeout = 30,
    ): \Laravel\Ai\Responses\AudioResponse {
        throw new \RuntimeException('Audio generation is not supported by this gateway.');
    }

    public function generateTranscription(
        TranscriptionProvider $provider,
        string $model,
        \Laravel\Ai\Contracts\Files\TranscribableAudio $audio,
        ?string $language = null,
        bool $diarize = false,
        int $timeout = 30,
    ): \Laravel\Ai\Responses\TranscriptionResponse {
        throw new \RuntimeException('Transcription is not supported by this gateway.');
    }

    public function generateEmbeddings(
        EmbeddingProvider $provider,
        string $model,
        array $inputs,
        int $dimensions,
        int $timeout = 30,
    ): \Laravel\Ai\Responses\EmbeddingsResponse {
        throw new \RuntimeException('Embeddings are not supported by this gateway.');
    }
}
