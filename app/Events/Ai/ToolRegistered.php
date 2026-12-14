<?php

namespace App\Events\Ai;

class ToolRegistered
{
    public function __construct(
        public string $name,
        public string $class,
        public string $category = 'default'
    ) {}
}
