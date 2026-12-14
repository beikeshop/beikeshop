<?php

namespace Beike\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Laravel\Ai\Contracts\Agent agent(?string $scene = null)
 * @method static bool hasAgent(string $scene)
 * @method static array scenes()
 * @method static \Laravel\Ai\Contracts\Tool tool(string $name)
 * @method static bool hasTool(string $name)
 * @method static array searchTools(string $keyword)
 * @method static array toolCategories()
 * @method static void registerAgent(string $scene, string $class)
 * @method static void registerTool(string $name, string $class, string $category = 'default')
 * @method static void addToolToAgent(string $scene, string $toolName)
 * @method static void flushCache()
 * @method static void flushAgentCache(string $scene)
 * @method static void flushToolCache(string $name)
 */
class AiExtension extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'ai.extension';
    }
}
