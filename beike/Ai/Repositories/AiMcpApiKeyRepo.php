<?php

namespace Beike\Ai\Repositories;

use Beike\Ai\Models\AiMcpApiKey;

class AiMcpApiKeyRepo
{
    public static function findByKey(string $key): ?AiMcpApiKey
    {
        return AiMcpApiKey::where('key', $key)->first();
    }

    public static function findActiveByKey(string $key): ?AiMcpApiKey
    {
        return AiMcpApiKey::where('key', $key)
            ->where('is_active', true)
            ->first();
    }

    public static function createKey(array $data): AiMcpApiKey
    {
        $data['key'] = AiMcpApiKey::generateKey();

        if (! isset($data['is_active'])) {
            $data['is_active'] = true;
        }

        if (isset($data['generate_secret']) && $data['generate_secret']) {
            $data['secret'] = AiMcpApiKey::generateSecret();
        }

        return AiMcpApiKey::create($data);
    }

    public static function updateLastUsed(AiMcpApiKey $apiKey): void
    {
        $apiKey->update(['last_used_at' => now()]);
    }

    public static function deactivate(AiMcpApiKey $apiKey): void
    {
        $apiKey->update(['is_active' => false]);
    }

    public static function listActive(): array
    {
        return AiMcpApiKey::where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get()
            ->toArray();
    }

    public static function delete(AiMcpApiKey $apiKey): void
    {
        $apiKey->delete();
    }
}
