<?php

namespace Beike\Ai\Services\Memory;

class SharedMemory
{
    protected array $data = [];

    protected string $scope;

    public function __construct(string $scope)
    {
        $this->scope = $scope;
    }

    public function put(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($this->data[$key]);
    }

    public function all(): array
    {
        return $this->data;
    }

    public function scope(): string
    {
        return $this->scope;
    }

    public function clear(): void
    {
        $this->data = [];
    }
}
