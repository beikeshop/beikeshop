<?php

namespace App\Events\Ai;

class AgentRegistered
{
    public function __construct(
        public string $scene,
        public string $class
    ) {}
}
