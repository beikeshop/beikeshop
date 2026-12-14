<?php

namespace App\Events\Ai;

class PluginAgentRegistered
{
    public function __construct(
        public string $pluginCode,
        public string $scene,
        public string $agentClass
    ) {}
}
