<?php

namespace Beike\Ai\Services\Intent;

class IntentResult
{
    public function __construct(
        public readonly string $intent,
        public readonly float $confidence,
        public readonly array $parameters,
        public readonly string $reasoning,
        public readonly ?string $toolName = null,
    ) {}

    public function isHighConfidence(): bool
    {
        return $this->confidence >= ConfidenceThreshold::getHighThreshold();
    }

    public function isMediumConfidence(): bool
    {
        return $this->confidence >= ConfidenceThreshold::getMediumThreshold();
    }

    public function requiresConfirmation(): bool
    {
        return ConfidenceThreshold::shouldConfirm($this->confidence);
    }

    public function shouldAskForMore(): bool
    {
        return ConfidenceThreshold::shouldAsk($this->confidence);
    }

    public function toArray(): array
    {
        return [
            'intent'      => $this->intent,
            'confidence'  => $this->confidence,
            'parameters'  => $this->parameters,
            'reasoning'   => $this->reasoning,
            'tool_name'   => $this->toolName,
        ];
    }
}
