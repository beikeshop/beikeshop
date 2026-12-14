<?php

namespace Beike\Ai\Services\Async;

/**
 * 任务 ID
 */
class JobId
{
    protected string $id;

    public function __construct(string $id)
    {
        $this->id = $id;
    }

    public function __toString(): string
    {
        return $this->id;
    }

    public function getId(): string
    {
        return $this->id;
    }
}
