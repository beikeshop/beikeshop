<?php

namespace Beike\Services;

use Beike\Repositories\SettingRepo;
use Carbon\Carbon;
use Illuminate\Support\Str;

class UcpOAuthService
{
    public function issueAccessToken(string $clientId, string $clientSecret, int $ttlSeconds = 3600): ?array
    {
        $enabled            = (int) system_setting('base.ucp_oauth_enabled', 1) === 1;
        $configuredClientId = trim((string) system_setting('base.ucp_oauth_client_id', ''));
        $configuredSecret   = (string) system_setting('base.ucp_oauth_client_secret', '');

        if (! $enabled || $configuredClientId === '' || $configuredSecret === '') {
            return null;
        }

        if (! hash_equals($configuredClientId, $clientId) || ! hash_equals($configuredSecret, $clientSecret)) {
            return null;
        }

        $ttlSeconds      = max(60, $ttlSeconds);
        $expiresAtTs     = Carbon::now()->timestamp + $ttlSeconds;
        $nonce           = Str::random(16);
        $payload         = $configuredClientId . '.' . $expiresAtTs . '.' . $nonce;
        $signatureSecret = $this->resolveTokenSignKey($configuredSecret);
        $signature       = hash_hmac('sha256', $payload, $signatureSecret);
        $rawToken        = 'ucp_at_' . base64_encode($payload . '.' . $signature);
        $expiresAt       = Carbon::now()->addSeconds(max(60, $ttlSeconds));

        return [
            'access_token' => $rawToken,
            'token_type'   => 'Bearer',
            'expires_in'   => $expiresAt->diffInSeconds(Carbon::now()),
        ];
    }

    public function verifyAccessToken(string $token): bool
    {
        $enabled            = (int) system_setting('base.ucp_oauth_enabled', 1) === 1;
        $configuredClientId = trim((string) system_setting('base.ucp_oauth_client_id', ''));
        $configuredSecret   = (string) system_setting('base.ucp_oauth_client_secret', '');
        if (! $enabled || $token === '' || $configuredClientId === '' || $configuredSecret === '') {
            return false;
        }

        if (! str_starts_with($token, 'ucp_at_')) {
            return false;
        }

        $encoded = substr($token, strlen('ucp_at_'));
        $decoded = base64_decode($encoded, true);
        if (! is_string($decoded) || $decoded === '') {
            return false;
        }

        $parts = explode('.', $decoded);
        if (count($parts) !== 4) {
            return false;
        }

        [$clientId, $expiresAtTs, $nonce, $signature] = $parts;
        if (! hash_equals($configuredClientId, (string) $clientId)) {
            return false;
        }

        $expiresAtInt = (int) $expiresAtTs;
        if ($expiresAtInt <= Carbon::now()->timestamp) {
            return false;
        }

        $payload         = $clientId . '.' . $expiresAtTs . '.' . $nonce;
        $signatureSecret = $this->resolveTokenSignKey($configuredSecret);
        $expected        = hash_hmac('sha256', $payload, $signatureSecret);
        if (! hash_equals($expected, (string) $signature)) {
            return false;
        }

        return true;
    }

    public function createOrRotateClient(): array
    {
        $plainSecret = Str::random(48);
        $clientId    = trim((string) system_setting('base.ucp_oauth_client_id', ''));
        if ($clientId === '') {
            $clientId = 'ucp_cli_' . Str::lower(Str::random(24));
        }

        SettingRepo::storeValue('ucp_oauth_enabled', 1);
        SettingRepo::storeValue('ucp_oauth_client_id', $clientId);
        SettingRepo::storeValue('ucp_oauth_client_secret', $plainSecret);
        SettingRepo::storeValue('ucp_oauth_token_sign_key', Str::random(64));

        return [
            'client_id'     => $clientId,
            'client_secret' => $plainSecret,
        ];
    }

    public function updateEnabled(bool $enabled): void
    {
        SettingRepo::storeValue('ucp_oauth_enabled', $enabled ? 1 : 0);
    }

    private function resolveTokenSignKey(string $clientSecret): string
    {
        $signKey = trim((string) system_setting('base.ucp_oauth_token_sign_key', ''));
        if ($signKey !== '') {
            return $signKey;
        }

        return hash('sha256', $clientSecret);
    }
}
