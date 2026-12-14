<?php

namespace Beike\Ai\Services;

class AiProviderError
{
    public function __construct(
        public bool $isPartialFailure,
        public bool $isCompleteFailure,
        public string $message,
        public string $primaryProvider,
        public ?string $successfulFallback = null,
        public array $failedProviders = [],
    ) {}
}
