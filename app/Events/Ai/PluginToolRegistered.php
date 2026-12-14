<?php

namespace App\Events\Ai;

class PluginToolRegistered
{
    public function __construct(
        public string $pluginCode,
        public string $name,
        public string $class,
        public string $category = 'default'
    ) {}
}
