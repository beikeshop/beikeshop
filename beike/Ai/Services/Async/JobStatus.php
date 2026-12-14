<?php

namespace Beike\Ai\Services\Async;

/**
 * 任务状态
 */
class JobStatus
{
    public const PENDING = 'pending';

    public const RUNNING = 'running';

    public const COMPLETED = 'completed';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    protected string $status;

    protected ?string $message;

    protected int $progress;

    protected array $metadata;

    public function __construct(
        string $status,
        ?string $message = null,
        int $progress = 0,
        array $metadata = []
    ) {
        $this->status   = $status;
        $this->message  = $message;
        $this->progress = $progress;
        $this->metadata = $metadata;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getProgress(): int
    {
        return $this->progress;
    }

    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function isRunning(): bool
    {
        return $this->status === self::RUNNING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::FAILED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::CANCELLED;
    }

    public function toArray(): array
    {
        return [
            'status'   => $this->status,
            'message'  => $this->message,
            'progress' => $this->progress,
            'metadata' => $this->metadata,
        ];
    }
}
