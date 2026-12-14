<?php

namespace Beike\Ai\Services\Memory;

use Beike\Ai\Services\AiExtensionService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * 向量记忆策略
 * 基于向量数据库的语义记忆
 */
class VectorMemoryStrategy extends BaseMemoryStrategy
{
    /**
     * AI 扩展服务
     */
    protected AiExtensionService $extensionService;

    /**
     * HTTP 客户端
     */
    protected Client $httpClient;

    /**
     * Embedding 提供商
     */
    protected string $embeddingProvider;

    /**
     * Embedding 模型
     */
    protected string $embeddingModel;

    /**
     * 向量维度
     */
    protected int $vectorDimension;

    /**
     * 相似度阈值
     */
    protected float $similarityThreshold;

    protected ?string $sessionId = null;

    public function __construct(
        AiExtensionService $extensionService,
        ?Client $httpClient = null,
        ?string $embeddingProvider = null,
        ?string $embeddingModel = null,
        ?int $vectorDimension = null,
        float $similarityThreshold = 0.7
    ) {
        $this->extensionService    = $extensionService;
        $this->httpClient          = $httpClient        ?? new Client(['timeout' => 30]);
        $this->embeddingProvider   = $embeddingProvider ?? config('ai.memory.embedding_provider', 'ollama');
        $this->embeddingModel      = $embeddingModel    ?? config('ai.memory.embedding_model', '');
        $this->vectorDimension     = $vectorDimension   ?? config('ai.memory.vector_dimension', 768);
        $this->similarityThreshold = $similarityThreshold;
    }

    public function setSessionId(?string $sessionId): void
    {
        $this->sessionId = $sessionId;
    }

    /**
     * 存储记忆
     */
    public function store(string $key, mixed $value, array $context = []): void
    {
        $sessionId       = $context['session_id'] ?? $this->sessionId ?? 'default';
        $this->sessionId = $sessionId;
        $content         = is_string($value) ? $value : json_encode($value);

        try {
            // 生成 Embedding
            $embedding = $this->generateEmbedding($content);

            $payload = [
                'session_id' => $sessionId,
                'key'        => $key,
                'content'    => json_encode(['value' => $value]),
                'metadata'   => json_encode($context),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($this->supportsVectorSearch()) {
                $payload['embedding'] = $this->formatVectorForPostgres($embedding);
            }

            DB::table('ai_memories')->insert($payload);

            Log::info('Vector memory stored', [
                'session_id' => $sessionId,
                'key'        => $key,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to store vector memory', [
                'error' => $e->getMessage(),
                'key'   => $key,
            ]);
        }
    }

    /**
     * 检索相关记忆
     */
    public function retrieve(string $query, int $limit = 10): array
    {
        $sessionId = $this->sessionId;
        if ($sessionId === null || $sessionId === '') {
            return [];
        }

        try {
            if (! $this->supportsVectorSearch()) {
                $results = DB::table('ai_memories')
                    ->where('session_id', $sessionId)
                    ->orderByDesc('created_at')
                    ->limit($limit)
                    ->get([
                        'id',
                        'session_id',
                        'key',
                        'content',
                        'metadata',
                    ]);
            } else {
                $queryEmbedding = $this->generateEmbedding($query);

                $results = DB::select('
                    SELECT id, session_id, key, content, metadata,
                           1 - (embedding <=> ?) as similarity
                    FROM ai_memories
                    WHERE session_id = ?
                      AND 1 - (embedding <=> ?) >= ?
                    ORDER BY similarity DESC
                    LIMIT ?
                ', [
                    $this->formatVectorForPostgres($queryEmbedding),
                    $sessionId,
                    $this->formatVectorForPostgres($queryEmbedding),
                    $this->similarityThreshold,
                    $limit,
                ]);
            }

            return array_map(function ($row) {
                return [
                    'id'         => $row->id,
                    'session_id' => $row->session_id,
                    'key'        => $row->key,
                    'content'    => json_decode($row->content, true),
                    'metadata'   => json_decode($row->metadata, true),
                    'similarity' => $row->similarity,
                ];
            }, $results);
        } catch (\Throwable $e) {
            Log::error('Failed to retrieve vector memory', [
                'error' => $e->getMessage(),
                'query' => $query,
            ]);

            return [];
        }
    }

    /**
     * 生成记忆摘要
     */
    public function summarize(array $memories): string
    {
        if (empty($memories)) {
            return '';
        }

        $summary = "相关记忆:\n";
        foreach ($memories as $memory) {
            $content    = $memory['content']['value'] ?? '';
            $value      = is_array($content) ? json_encode($content) : $content;
            $similarity = $memory['similarity'] ?? 0;
            $summary .= "- {$memory['key']}: {$value} (相似度: " . round($similarity, 2) . ")\n";
        }

        return $summary;
    }

    /**
     * 删除记忆
     */
    public function forget(string $key): void
    {
        $sessionId = $this->sessionId;
        if ($sessionId === null || $sessionId === '') {
            Log::warning('Skipping vector memory forget without session scope', ['key' => $key]);

            return;
        }

        try {
            DB::table('ai_memories')
                ->where('session_id', $sessionId)
                ->where('key', $key)
                ->delete();
            Log::info('Vector memory forgotten', ['key' => $key, 'session_id' => $sessionId]);
        } catch (\Throwable $e) {
            Log::error('Failed to forget vector memory', [
                'error' => $e->getMessage(),
                'key'   => $key,
            ]);
        }
    }

    /**
     * 清空所有记忆（可按 session_id 限定范围）
     */
    public function clear(?string $sessionId = null): void
    {
        $targetSessionId = $sessionId ?? $this->sessionId;
        if ($targetSessionId === null || $targetSessionId === '') {
            Log::warning('Skipping vector memory clear without session scope');

            return;
        }

        try {
            DB::table('ai_memories')
                ->where('session_id', $targetSessionId)
                ->delete();
            Log::info('Clearing vector memories for session', ['session_id' => $targetSessionId]);
        } catch (\Throwable $e) {
            Log::error('Failed to clear vector memories', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 获取策略名称
     */
    public function getName(): string
    {
        return 'vector';
    }

    /**
     * 生成 Embedding（调用真实 AI 提供商 API）
     *
     * @throws RuntimeException
     * @throws GuzzleException
     */
    protected function generateEmbedding(string $text): array
    {
        return match ($this->embeddingProvider) {
            'ollama' => $this->generateOllamaEmbedding($text),
            'openai' => $this->generateOpenAiEmbedding($text),
            default  => throw new RuntimeException(
                "Unsupported embedding provider: {$this->embeddingProvider}. Supported: ollama, openai."
            ),
        };
    }

    /**
     * 调用 Ollama /api/embeddings 生成嵌入
     *
     * @throws GuzzleException
     */
    protected function generateOllamaEmbedding(string $text): array
    {
        $ollamaUrl = rtrim((string) config('ai.providers.ollama.url', 'http://localhost:11434'), '/');

        $response = $this->httpClient->post("{$ollamaUrl}/api/embeddings", [
            'json' => [
                'model'  => $this->embeddingModel,
                'prompt' => $text,
            ],
        ]);

        $body = json_decode((string) $response->getBody(), true);

        if (! isset($body['embedding']) || ! is_array($body['embedding'])) {
            throw new RuntimeException('Invalid Ollama embedding response: missing embedding array.');
        }

        return $body['embedding'];
    }

    /**
     * 调用 OpenAI /v1/embeddings 生成嵌入
     *
     * @throws GuzzleException
     */
    protected function generateOpenAiEmbedding(string $text): array
    {
        $apiKey  = (string) config('ai.providers.openai.key', '');
        $baseUrl = rtrim((string) config('ai.providers.openai.url', 'https://api.openai.com/v1'), '/');

        if (empty($apiKey)) {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $response = $this->httpClient->post("{$baseUrl}/embeddings", [
            'headers' => [
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'model' => $this->embeddingModel,
                'input' => $text,
            ],
        ]);

        $body = json_decode((string) $response->getBody(), true);

        if (! isset($body['data'][0]['embedding']) || ! is_array($body['data'][0]['embedding'])) {
            throw new RuntimeException('Invalid OpenAI embedding response: missing embedding array.');
        }

        return $body['data'][0]['embedding'];
    }

    /**
     * 格式化向量为 PostgreSQL 格式
     */
    protected function formatVectorForPostgres(array $vector): string
    {
        return '[' . implode(',', $vector) . ']';
    }

    protected function supportsVectorSearch(): bool
    {
        return DB::connection()->getDriverName() === 'pgsql'
            && \Schema::hasColumn('ai_memories', 'embedding');
    }
}
