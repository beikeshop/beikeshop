<?php

namespace Beike\Ai\Services\Memory;

use Beike\Ai\Models\AiMemory;
use Beike\Ai\Repositories\AiMemoryRepo;

class SessionMemoryStrategy extends BaseMemoryStrategy
{
    protected ?string $sessionId = null;

    public function setSessionId(?string $sessionId): void
    {
        $this->sessionId = $sessionId;
    }

    public function store(string $key, mixed $value, array $context = []): void
    {
        $sessionId = $context['session_id'] ?? $this->sessionId ?? throw new \InvalidArgumentException('session_id is required');

        AiMemory::create([
            'session_id' => $sessionId,
            'key'        => $key,
            'content'    => is_array($value) ? $value : ['value' => $value],
            'metadata'   => $context,
        ]);
    }

    public function retrieve(string $query, int $limit = 10): array
    {
        $sessionId = $this->sessionId ?? session_id();
        if (! $sessionId) {
            return [];
        }

        return AiMemoryRepo::getAllBySession($sessionId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function summarize(array $memories): string
    {
        if (empty($memories)) {
            return '';
        }

        $summary = "会话记忆摘要:\n";
        foreach (array_reverse($memories) as $memory) {
            $content = $memory['content'] ?? [];
            $key     = $memory['key']     ?? 'unknown';

            if (is_array($content) && isset($content['prompt'], $content['response'])) {
                $summary .= "- [{$key}] Q: {$content['prompt']}\n  A: {$content['response']}\n";
            } else {
                $value = is_array($content) ? json_encode($content) : $content;
                $summary .= "- [{$key}]: {$value}\n";
            }
        }

        return $summary;
    }

    public function forget(string $key): void
    {
        $sessionId = $this->sessionId ?? session_id();
        if ($sessionId) {
            AiMemory::where('session_id', $sessionId)->where('key', $key)->delete();
        }
    }

    public function clear(?string $sessionId = null): void
    {
        $targetSessionId = $sessionId ?? $this->sessionId ?? session_id();
        if ($targetSessionId) {
            AiMemory::where('session_id', $targetSessionId)->delete();
        }
    }

    public function getName(): string
    {
        return 'session';
    }
}
