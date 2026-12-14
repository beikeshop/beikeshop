<?php

namespace Beike\Ai\Support;

use Beike\Ai\Services\AiExtensionService;
use Illuminate\Contracts\Container\Container;
use Laravel\Ai\Contracts\Tool;

class ToolPool
{
    protected array $pool = [];

    public function __construct(
        protected Container $container
    ) {}

    public function resolve(string $name): Tool
    {
        if (! isset($this->pool[$name])) {
            $service = app(AiExtensionService::class);

            if ($service->hasTool($name)) {
                $this->pool[$name] = $service->tool($name);
            } else {
                $instance = $this->container->make($name);

                if (! $instance instanceof Tool) {
                    throw new \InvalidArgumentException("Class {$name} does not implement Tool interface");
                }

                $this->pool[$name] = $instance;
            }
        }

        return $this->pool[$name];
    }

    public function has(string $name): bool
    {
        if (isset($this->pool[$name])) {
            return true;
        }

        return app(AiExtensionService::class)->hasTool($name);
    }

    public function flush(): void
    {
        $this->pool = [];
    }
}
