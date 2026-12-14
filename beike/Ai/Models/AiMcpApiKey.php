<?php

namespace Beike\Ai\Models;

use Beike\Models\Base;
use Illuminate\Support\Carbon;

class AiMcpApiKey extends Base
{
    protected $fillable = [
        'name',
        'key',
        'secret',
        'allowed_tools',
        'rate_limit',
        'is_active',
        'last_used_at',
        'expires_at',
    ];

    protected $casts = [
        'allowed_tools' => 'array',
        'is_active'     => 'boolean',
        'rate_limit'    => 'integer',
        'last_used_at'  => 'datetime',
        'expires_at'    => 'datetime',
    ];

    protected $hidden = ['secret'];

    public function isExpired(): bool
    {
        if ($this->expires_at === null) {
            return false;
        }

        return Carbon::now()->greaterThan($this->expires_at);
    }

    public function isAllowedTool(string $toolName): bool
    {
        // null = allow all, [] = allow none, ['tool_a'] = only allow tool_a
        if ($this->allowed_tools === null) {
            return true;
        }

        if ($this->allowed_tools === []) {
            return false;
        }

        return in_array($toolName, $this->allowed_tools, true);
    }

    public static function generateKey(): string
    {
        return 'ak_' . bin2hex(random_bytes(24));
    }

    public static function generateSecret(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function maskedKey(): string
    {
        return substr($this->key, 0, 8) . str_repeat('*', 16);
    }
}
