<?php

namespace Beike\Ai\Services\Intent;

use Beike\Ai\Support\AiIntentGuardConfig;

/**
 * 区分 HITL「确认/取消」与业务写操作指令，避免关键词误判。
 */
class ConfirmationSemanticsService
{
    public const CLASS_HITL_CONFIRM = 'hitl_confirm';

    public const CLASS_HITL_CANCEL = 'hitl_cancel';

    public const CLASS_BUSINESS_WRITE = 'business_write';

    public const CLASS_CHAT = 'chat';

    public function __construct(
        private readonly IntentGuardService $intentGuard
    ) {}

    /**
     * @param array<int, array<string, mixed>> $history
     */
    public function classify(string $message, array $history = [], ?string $scene = null): string
    {
        $normalized = mb_strtolower(trim($message));
        if ($normalized === '') {
            return self::CLASS_CHAT;
        }

        if ($this->intentGuard->messageLooksLikeSubstantiveWrite($message, $history, $scene)) {
            return self::CLASS_BUSINESS_WRITE;
        }

        if ($this->isHitlConfirm($message)) {
            return self::CLASS_HITL_CONFIRM;
        }

        if ($this->isHitlCancel($message, $history)) {
            return self::CLASS_HITL_CANCEL;
        }

        return self::CLASS_CHAT;
    }

    public function isHitlConfirm(string $message): bool
    {
        $lowerMessage = mb_strtolower(trim($message));
        if ($lowerMessage === '') {
            return false;
        }

        $config = AiIntentGuardConfig::confirmationSemantics();
        $exact  = array_map(
            static fn ($item) => mb_strtolower(trim((string) $item)),
            (array) ($config['confirm_exact'] ?? [])
        );

        if (in_array($lowerMessage, $exact, true)) {
            return true;
        }

        $maxLength = (int) ($config['confirm_max_length'] ?? 24);
        if (mb_strlen($message) > $maxLength) {
            return false;
        }

        if (! str_contains($lowerMessage, '确认') || str_contains($lowerMessage, '取消')) {
            return false;
        }

        foreach ((array) ($config['confirm_fuzzy_exclude_patterns'] ?? []) as $pattern) {
            $pattern = trim((string) $pattern);
            if ($pattern !== '' && str_contains($lowerMessage, mb_strtolower($pattern))) {
                return false;
            }
        }

        return true;
    }

    public function isHitlCancel(string $message, array $history = []): bool
    {
        if ($this->intentGuard->messageLooksLikeSubstantiveWrite($message, $history)) {
            return false;
        }

        $lowerMessage = mb_strtolower(trim($message));
        if ($lowerMessage === '') {
            return false;
        }

        $config = AiIntentGuardConfig::confirmationSemantics();
        $exact  = array_map(
            static fn ($item) => mb_strtolower(trim((string) $item)),
            (array) ($config['cancel_exact'] ?? [])
        );

        if (in_array($lowerMessage, $exact, true)) {
            return true;
        }

        if (! str_contains($lowerMessage, '取消')) {
            return false;
        }

        foreach ((array) ($config['cancel_fuzzy_exclude_labels'] ?? []) as $label) {
            $label = mb_strtolower(trim((string) $label));
            if ($label !== '' && str_contains($lowerMessage, $label)) {
                return false;
            }
        }

        return true;
    }
}
