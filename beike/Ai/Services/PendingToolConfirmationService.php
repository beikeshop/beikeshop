<?php

namespace Beike\Ai\Services;

use Beike\Ai\Support\AiToolFlowConfig;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PendingToolConfirmationService
{
    protected int $ttlSeconds = 600;

    public function create(
        int $adminUserId,
        string $scene,
        string $clientSessionId,
        ?string $conversationId,
        string $toolName,
        string $toolClass,
        array $arguments,
        string $confirmationMessage,
        ?int $ttlSeconds = null
    ): array {
        $ttlSeconds      = $ttlSeconds && $ttlSeconds > 0 ? $ttlSeconds : $this->ttlSeconds;
        $conversationId  = $this->normalizeConversationId($conversationId);
        $clientSessionId = $this->normalizeClientSessionId($clientSessionId);
        $cacheKey        = $this->cacheKey($adminUserId, $scene, $clientSessionId, $conversationId);

        $record = [
            'id'                   => (string) Str::uuid(),
            'admin_user_id'        => $adminUserId,
            'scene'                => $scene,
            'client_session_id'    => $clientSessionId,
            'conversation_id'      => $conversationId,
            'tool_name'            => $toolName,
            'tool_class'           => $toolClass,
            'arguments'            => $arguments,
            'confirmation_message' => $confirmationMessage,
            'created_at'           => now()->toIso8601String(),
            'expires_at'           => now()->addSeconds($ttlSeconds)->toIso8601String(),
        ];

        $this->persistRecord($cacheKey, $record, $ttlSeconds);

        $indexKey = "ai.pending_confirmation_index.{$adminUserId}.{$scene}.{$record['id']}";
        $this->cache()->put($indexKey, $cacheKey, $ttlSeconds);

        return $record;
    }

    public function current(
        int $adminUserId,
        string $scene,
        string $clientSessionId,
        ?string $conversationId = null
    ): ?array {
        foreach ($this->lookupKeys($adminUserId, $scene, $clientSessionId, $conversationId) as $cacheKey) {
            $record = $this->readRecordFromCacheKey($cacheKey);
            if ($record !== null) {
                return $record;
            }
        }

        return null;
    }

    /**
     * 通过 confirmation_id 直接查找记录，作为 current() 的兜底方案。
     */
    public function findByConfirmationId(
        int $adminUserId,
        string $scene,
        string $confirmationId
    ): ?array {
        $indexKey = "ai.pending_confirmation_index.{$adminUserId}.{$scene}.{$confirmationId}";
        $cacheKey = $this->cache()->get($indexKey);

        if (! is_string($cacheKey) || $cacheKey === '') {
            return null;
        }

        return $this->readRecordFromCacheKey($cacheKey);
    }

    public function cancel(
        int $adminUserId,
        string $scene,
        string $clientSessionId,
        ?string $conversationId = null
    ): bool {
        $record = $this->current($adminUserId, $scene, $clientSessionId, $conversationId);
        if ($record) {
            $this->forgetRecord($record);

            return true;
        }

        foreach ($this->lookupKeys($adminUserId, $scene, $clientSessionId, $conversationId) as $cacheKey) {
            $this->forgetCacheKey($cacheKey);
        }

        return true;
    }

    public function cancelByConfirmationId(
        int $adminUserId,
        string $scene,
        string $confirmationId
    ): bool {
        $record = $this->findByConfirmationId($adminUserId, $scene, $confirmationId);
        if (! $record) {
            return false;
        }

        $this->forgetRecord($record);

        return true;
    }

    protected function forgetConfirmationIndex(
        int $adminUserId,
        string $scene,
        string $confirmationId
    ): void {
        $indexKey = "ai.pending_confirmation_index.{$adminUserId}.{$scene}.{$confirmationId}";
        $this->cache()->forget($indexKey);
    }

    public function consume(
        string $confirmationId,
        int $adminUserId,
        string $scene,
        string $clientSessionId,
        ?string $conversationId,
        string $toolName,
        array $arguments
    ): ?array {
        $record = $this->current($adminUserId, $scene, $clientSessionId, $conversationId);

        if (! $record) {
            $record = $this->findByConfirmationId($adminUserId, $scene, $confirmationId);
        }

        if (! $record) {
            \Illuminate\Support\Facades\Log::warning('PendingToolConfirmation: consume() record not found', [
                'confirmation_id'   => $confirmationId,
                'admin_user_id'     => $adminUserId,
                'scene'             => $scene,
                'client_session_id' => $clientSessionId,
                'conversation_id'   => $conversationId,
                'tool_name'         => $toolName,
            ]);

            return null;
        }

        $idMatch        = $record['id']        === $confirmationId;
        $toolNameMatch  = $record['tool_name'] === $toolName;
        $argumentsMatch = $record['arguments'] == $arguments;

        if (! $idMatch || ! $toolNameMatch || ! $argumentsMatch) {
            \Illuminate\Support\Facades\Log::warning('PendingToolConfirmation: consume() validation mismatch', [
                'confirmation_id'      => $confirmationId,
                'record_id'            => $record['id'],
                'id_match'             => $idMatch,
                'expected_tool_name'   => $toolName,
                'record_tool_name'     => $record['tool_name'],
                'tool_name_match'      => $toolNameMatch,
                'expected_arguments'   => $arguments,
                'record_arguments'     => $record['arguments'],
                'arguments_match'      => $argumentsMatch,
            ]);

            return null;
        }

        $this->forgetRecord($record);

        return $record;
    }

    public function promoteConversation(
        int $adminUserId,
        string $scene,
        string $clientSessionId,
        ?string $conversationId
    ): ?array {
        $conversationId = $this->normalizeConversationId($conversationId);
        if ($conversationId === null) {
            return null;
        }

        $conversationKey   = $this->cacheKey($adminUserId, $scene, $clientSessionId, $conversationId);
        $existing          = $this->readRecordFromCacheKey($conversationKey);
        if ($existing !== null) {
            return $existing;
        }

        $clientKey = $this->cacheKey($adminUserId, $scene, $clientSessionId);
        $record    = $this->readRecordFromCacheKey($clientKey);
        if ($record === null) {
            return null;
        }

        $record['conversation_id'] = $conversationId;
        $ttlSeconds                = $this->ttlSecondsRemaining($record);

        $this->persistRecord($conversationKey, $record, $ttlSeconds);

        if (isset($record['id'])) {
            $indexKey = "ai.pending_confirmation_index.{$adminUserId}.{$scene}.{$record['id']}";
            $this->cache()->put($indexKey, $conversationKey, $ttlSeconds);
        }

        $this->forgetCacheKey($clientKey);

        return $record;
    }

    protected function usesLegacyStorage(): bool
    {
        return AiToolFlowConfig::usesLegacyConfirmationStorage();
    }

    protected function cache(): CacheRepository
    {
        return Cache::store((string) config('ai.cache_store', 'redis'));
    }

    protected function persistRecord(string $cacheKey, array $record, int $ttlSeconds): void
    {
        $this->cache()->put($cacheKey, $record, $ttlSeconds);

        if (! $this->usesLegacyStorage()) {
            return;
        }

        $this->putSessionRecord($this->sessionKey($cacheKey), $record);
        $this->putFileRecord($this->filePath($cacheKey), $record);
    }

    protected function readRecordFromCacheKey(string $cacheKey): ?array
    {
        if ($this->usesLegacyStorage()) {
            $fileRecord = $this->getFileRecord($this->filePath($cacheKey));
            if (is_array($fileRecord)) {
                return $fileRecord;
            }

            $sessionRecord = $this->getSessionRecord($this->sessionKey($cacheKey));
            if (is_array($sessionRecord)) {
                return $sessionRecord;
            }
        }

        $record = $this->cache()->get($cacheKey);
        if (! is_array($record)) {
            return null;
        }

        if ($this->isExpired($record)) {
            $this->forgetCacheKey($cacheKey);

            return null;
        }

        return $record;
    }

    protected function forgetRecord(array $record): void
    {
        $this->forgetCacheKey($this->cacheKeyForRecord($record));

        if (isset($record['id']) && $record['id'] !== '') {
            $this->forgetConfirmationIndex(
                (int) ($record['admin_user_id'] ?? 0),
                (string) ($record['scene'] ?? ''),
                (string) $record['id']
            );
        }
    }

    protected function forgetCacheKey(string $cacheKey): void
    {
        $this->cache()->forget($cacheKey);

        if (! $this->usesLegacyStorage()) {
            return;
        }

        $this->forgetSessionRecord($this->sessionKey($cacheKey));
        $this->forgetFileRecord($this->filePath($cacheKey));
    }

    protected function lookupKeys(
        int $adminUserId,
        string $scene,
        string $clientSessionId,
        ?string $conversationId = null
    ): array {
        $conversationId = $this->normalizeConversationId($conversationId);
        $keys           = [];

        if ($conversationId !== null) {
            $keys[] = $this->cacheKey($adminUserId, $scene, $clientSessionId, $conversationId);
        }

        $keys[] = $this->cacheKey($adminUserId, $scene, $clientSessionId);

        return array_values(array_unique($keys));
    }

    protected function cacheKey(
        int $adminUserId,
        string $scene,
        string $clientSessionId,
        ?string $conversationId = null
    ): string {
        if ($conversationId = $this->normalizeConversationId($conversationId)) {
            return "ai.pending_confirmation.{$adminUserId}.{$scene}.conversation.{$conversationId}";
        }

        $sessionId = $this->normalizeClientSessionId($clientSessionId);

        return "ai.pending_confirmation.{$adminUserId}.{$scene}.client.{$sessionId}";
    }

    protected function cacheKeyForRecord(array $record): string
    {
        return $this->cacheKey(
            (int) ($record['admin_user_id'] ?? 0),
            (string) ($record['scene'] ?? ''),
            (string) ($record['client_session_id'] ?? ''),
            $record['conversation_id'] ?? null
        );
    }

    protected function sessionKey(string $cacheKey): string
    {
        return 'ai_pending_confirmation.' . md5($cacheKey);
    }

    protected function sessionKeyForRecord(array $record): string
    {
        return $this->sessionKey($this->cacheKeyForRecord($record));
    }

    protected function filePath(string $cacheKey): string
    {
        return storage_path('framework/ai/pending-confirmations/' . md5($cacheKey) . '.json');
    }

    protected function filePathForRecord(array $record): string
    {
        return $this->filePath($this->cacheKeyForRecord($record));
    }

    protected function putSessionRecord(string $sessionKey, array $record): void
    {
        if (! app()->bound('session')) {
            return;
        }

        try {
            session()->put($sessionKey, $record);
            session()->save();
        } catch (\Throwable) {
        }
    }

    protected function getSessionRecord(string $sessionKey): ?array
    {
        if (! app()->bound('session')) {
            return null;
        }

        try {
            $record = session()->get($sessionKey);

            return is_array($record) ? $record : null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function forgetSessionRecord(string $sessionKey): void
    {
        if (! app()->bound('session')) {
            return;
        }

        try {
            session()->forget($sessionKey);
            session()->save();
        } catch (\Throwable) {
        }
    }

    protected function putFileRecord(string $filePath, array $record): void
    {
        try {
            File::ensureDirectoryExists(dirname($filePath));
            File::put($filePath, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable) {
        }
    }

    protected function getFileRecord(string $filePath): ?array
    {
        try {
            if (! File::exists($filePath)) {
                return null;
            }

            $decoded = json_decode((string) File::get($filePath), true);
            if (! is_array($decoded)) {
                return null;
            }

            if ($this->isExpired($decoded)) {
                $this->forgetFileRecord($filePath);

                return null;
            }

            return $decoded;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function forgetFileRecord(string $filePath): void
    {
        try {
            if (File::exists($filePath)) {
                File::delete($filePath);
            }
        } catch (\Throwable) {
        }
    }

    protected function isExpired(array $record): bool
    {
        $expiresAt = $record['expires_at'] ?? null;
        if (! is_string($expiresAt) || trim($expiresAt) === '') {
            return false;
        }

        try {
            return now()->greaterThanOrEqualTo($expiresAt);
        } catch (\Throwable) {
            return false;
        }
    }

    protected function normalizeClientSessionId(string $clientSessionId): string
    {
        $sessionId = trim($clientSessionId);

        return $sessionId !== '' ? $sessionId : 'default';
    }

    protected function normalizeConversationId(?string $conversationId): ?string
    {
        if ($conversationId === null) {
            return null;
        }

        $normalized = trim($conversationId);

        return $normalized !== '' ? $normalized : null;
    }

    protected function ttlSecondsRemaining(array $record): int
    {
        $expiresAt = $record['expires_at'] ?? null;
        if (! is_string($expiresAt) || trim($expiresAt) === '') {
            return $this->ttlSeconds;
        }

        try {
            return max(1, now()->diffInSeconds($expiresAt, false));
        } catch (\Throwable) {
            return $this->ttlSeconds;
        }
    }
}
