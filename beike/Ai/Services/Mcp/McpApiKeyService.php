<?php

namespace Beike\Ai\Services\Mcp;

use Beike\Ai\Models\AiMcpApiKey;
use Beike\Ai\Repositories\AiMcpApiKeyRepo;
use Illuminate\Support\Facades\Cache;

class McpApiKeyService
{
    private int $cacheTtl = 300;

    public function create(array $data): AiMcpApiKey
    {
        return AiMcpApiKeyRepo::createKey($data);
    }

    public function validate(string $key): array
    {
        $cacheKey = $this->cacheKeyFor($key);

        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            if ($cached === false) {
                return ['valid' => false, 'error' => 'API Key not found'];
            }

            $apiKey = AiMcpApiKeyRepo::findByKey($key);

            if ($apiKey === null) {
                Cache::forget($cacheKey);

                return ['valid' => false, 'error' => 'API Key not found'];
            }

            return $this->checkValidity($apiKey);
        }

        $apiKey = AiMcpApiKeyRepo::findByKey($key);

        if ($apiKey === null) {
            Cache::put($cacheKey, false, $this->cacheTtl);

            return ['valid' => false, 'error' => 'API Key not found'];
        }

        Cache::put($cacheKey, true, $this->cacheTtl);

        return $this->checkValidity($apiKey);
    }

    private function checkValidity(AiMcpApiKey $apiKey): array
    {
        if (! $apiKey->is_active) {
            return ['valid' => false, 'error' => 'API Key inactive'];
        }

        if ($apiKey->isExpired()) {
            return ['valid' => false, 'error' => 'API Key expired'];
        }

        return ['valid' => true, 'key_model' => $apiKey];
    }

    private function cacheKeyFor(string $key): string
    {
        return 'mcp_key:' . hash('sha256', $key);
    }

    public function canUseTool(AiMcpApiKey $apiKey, string $toolName): bool
    {
        return $apiKey->isAllowedTool($toolName);
    }

    public function updateLastUsed(AiMcpApiKey $apiKey): void
    {
        AiMcpApiKeyRepo::updateLastUsed($apiKey);
        Cache::forget($this->cacheKeyFor($apiKey->key));
    }

    public function deactivate(AiMcpApiKey $apiKey): void
    {
        AiMcpApiKeyRepo::deactivate($apiKey);
        Cache::forget($this->cacheKeyFor($apiKey->key));
    }

    public function listActive(): array
    {
        return AiMcpApiKeyRepo::listActive();
    }

    public function delete(AiMcpApiKey $apiKey): void
    {
        Cache::forget($this->cacheKeyFor($apiKey->key));
        AiMcpApiKeyRepo::delete($apiKey);
    }
}
