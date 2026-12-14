<?php

namespace Beike\Console\Commands;

use Beike\Ai\Services\AiExtensionService;
use Illuminate\Console\Command;

class AiAgentListCommand extends Command
{
    protected $signature = 'ai:agent:list';

    protected $description = 'List all registered AI agents';

    public function handle(AiExtensionService $service): int
    {
        $agents = $service->getRegisteredAgents();

        if (empty($agents)) {
            $this->info('No agents registered.');

            return 0;
        }

        $this->table(
            ['ID', 'Name', 'Description', 'Tools'],
            array_map(function ($agent) {
                return [
                    $agent['id']          ?? '-',
                    $agent['name']        ?? '-',
                    $agent['description'] ?? '-',
                    count($agent['tools'] ?? []),
                ];
            }, $agents)
        );

        return 0;
    }
}
