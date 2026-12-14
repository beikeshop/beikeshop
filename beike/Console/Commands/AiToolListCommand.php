<?php

namespace Beike\Console\Commands;

use Beike\Ai\Services\AiExtensionService;
use Illuminate\Console\Command;

class AiToolListCommand extends Command
{
    protected $signature = 'ai:tool:list';

    protected $description = 'List all registered AI tools';

    public function handle(AiExtensionService $service): int
    {
        $tools = $service->getRegisteredTools();

        if (empty($tools)) {
            $this->info('No tools registered.');

            return 0;
        }

        $this->table(
            ['ID', 'Name', 'Description', 'Agent'],
            array_map(function ($tool) {
                return [
                    $tool['id']          ?? '-',
                    $tool['name']        ?? '-',
                    $tool['description'] ?? '-',
                    $tool['agent']       ?? '-',
                ];
            }, $tools)
        );

        return 0;
    }
}
