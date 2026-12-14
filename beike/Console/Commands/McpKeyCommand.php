<?php

namespace Beike\Console\Commands;

use Beike\Ai\Models\AiMcpApiKey;
use Beike\Ai\Services\Mcp\McpApiKeyService;
use Illuminate\Console\Command;

class McpKeyCommand extends Command
{
    protected $signature = 'mcp:key
        {action : Action to perform (create|list|deactivate|delete)}
        {--name= : API Key name}
        {--tools= : Allowed tools (comma-separated)}
        {--limit=100 : Rate limit per minute}
        {--expires= : Expiration date (YYYY-MM-DD)}
        {--key= : API Key to deactivate or delete}';

    protected $description = 'Manage MCP API Keys';

    private McpApiKeyService $service;

    public function handle(): int
    {
        $this->service = app(McpApiKeyService::class);

        $action = $this->argument('action');

        return match ($action) {
            'create'     => $this->createKey(),
            'list'       => $this->listKeys(),
            'deactivate' => $this->deactivateKey(),
            'delete'     => $this->deleteKey(),
            default      => $this->invalidAction($action),
        };
    }

    private function createKey(): int
    {
        $name = $this->option('name') ?? 'MCP Key';

        $tools        = $this->option('tools');
        $allowedTools = $tools ? explode(',', $tools) : null;

        $apiKey = $this->service->create([
            'name'          => $name,
            'allowed_tools' => $allowedTools,
            'rate_limit'    => (int) $this->option('limit'),
            'expires_at'    => $this->option('expires'),
        ]);

        $this->info('API Key created successfully!');
        $this->table(
            ['ID', 'Name', 'Key', 'Allowed Tools', 'Rate Limit', 'Expires'],
            [
                [
                    $apiKey->id,
                    $apiKey->name,
                    $apiKey->key,
                    json_encode($apiKey->allowed_tools),
                    $apiKey->rate_limit,
                    $apiKey->expires_at ?? 'Never',
                ],
            ]
        );

        $this->warn('Save the Key securely. It cannot be retrieved again.');

        return self::SUCCESS;
    }

    private function listKeys(): int
    {
        $keys = AiMcpApiKey::orderBy('created_at', 'desc')->get();

        if ($keys->isEmpty()) {
            $this->info('No API Keys found.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Key', 'Active', 'Rate Limit', 'Last Used', 'Expires'],
            $keys->map(fn ($key) => [
                $key->id,
                $key->name,
                $key->maskedKey(),
                $key->is_active ? 'Yes' : 'No',
                $key->rate_limit,
                $key->last_used_at ?? 'Never',
                $key->expires_at   ?? 'Never',
            ])
        );

        return self::SUCCESS;
    }

    private function deactivateKey(): int
    {
        $key = $this->option('key');

        if (! $key) {
            $this->error('--key option is required for deactivate action.');

            return self::FAILURE;
        }

        $apiKey = AiMcpApiKey::where('key', $key)->first();

        if (! $apiKey) {
            $this->error('API Key not found.');

            return self::FAILURE;
        }

        $this->service->deactivate($apiKey);

        $this->info('API Key deactivated successfully.');

        return self::SUCCESS;
    }

    private function deleteKey(): int
    {
        $key = $this->option('key');

        if (! $key) {
            $this->error('--key option is required for delete action.');

            return self::FAILURE;
        }

        $apiKey = AiMcpApiKey::where('key', $key)->first();

        if (! $apiKey) {
            $this->error('API Key not found.');

            return self::FAILURE;
        }

        $this->service->delete($apiKey);

        $this->info('API Key deleted successfully.');

        return self::SUCCESS;
    }

    private function invalidAction(string $action): int
    {
        $this->error("Invalid action: {$action}");
        $this->info('Valid actions: create, list, deactivate, delete');

        return self::FAILURE;
    }
}
