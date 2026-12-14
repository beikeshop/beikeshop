<?php

namespace Beike\Listeners;

use App\Events\Ai\ToolRegistered;
use Beike\Ai\Services\AiCacheService;

class CacheToolSchemaListener
{
    public function __construct(
        protected AiCacheService $cache
    ) {}

    public function handle(ToolRegistered $event): void
    {
        $this->cache->forget("tool_schema.{$event->name}");
    }
}
