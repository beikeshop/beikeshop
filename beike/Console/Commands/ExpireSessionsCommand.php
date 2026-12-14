<?php

namespace Beike\Console\Commands;

use App\Events\Ai\SessionExpired;
use Beike\Ai\Services\AiCacheService;
use Beike\Ai\Services\AiSessionService;
use Illuminate\Console\Command;

class ExpireSessionsCommand extends Command
{
    protected $signature = 'ai:sessions:expire';

    protected $description = 'Check for expired sessions and fire SessionExpired events';

    public function handle(AiSessionService $sessionService, AiCacheService $cache): int
    {
        $expiredCount = 0;
        $checkedCount = 0;

        $registryKey = 'session.registry';
        $sessionIds  = $cache->get($registryKey, []);

        if (empty($sessionIds)) {
            $this->info('No sessions found in registry.');

            return Command::SUCCESS;
        }

        $this->info("Found {$this->formatCount(count($sessionIds))} sessions in registry. Checking...");

        foreach ($sessionIds as $sessionId) {
            $checkedCount++;

            $session = $cache->get("session.{$sessionId}");

            if ($session === null) {
                continue;
            }

            if (! $session->isValid()) {
                $expiredCount++;

                $this->line("  Session {$sessionId} (user: {$session->userId}) expired.");

                event(new SessionExpired(
                    sessionId: $sessionId,
                    userId: $session->userId,
                ));

                $cache->forget("session.{$sessionId}");
            }
        }

        $this->cleanupRegistry($sessionIds, $cache);

        $this->info("Checked {$checkedCount} sessions. {$expiredCount} expired.");

        return Command::SUCCESS;
    }

    protected function cleanupRegistry(array $sessionIds, AiCacheService $cache): void
    {
        $activeIds = [];

        foreach ($sessionIds as $sessionId) {
            if ($cache->has("session.{$sessionId}")) {
                $activeIds[] = $sessionId;
            }
        }

        $cache->set('session.registry', $activeIds, 86400 * 7);
    }

    private function formatCount(int $count): string
    {
        return number_format($count);
    }
}
