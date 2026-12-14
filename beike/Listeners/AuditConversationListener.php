<?php

namespace Beike\Listeners;

use App\Events\Ai\SessionCreated;
use Illuminate\Support\Facades\Log;

class AuditConversationListener
{
    public function handle(SessionCreated $event): void
    {
        $session = $event->session;

        Log::info('AI Session created', [
            'session_id' => $session->id,
            'user_id'    => $session->userId,
            'scene'      => $session->scene,
            'created_at' => $session->createdAt->toISOString(),
        ]);
    }
}
