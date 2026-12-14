<?php

namespace App\Events\Ai;

use Beike\Ai\Services\Session;

class SessionCreated
{
    public function __construct(
        public Session $session,
    ) {}
}
