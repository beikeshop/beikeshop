<?php

namespace Beike\Console\Commands;

use Beike\Ai\Services\Mcp\BeikeShopMcpServer;
use Illuminate\Console\Command;
use Laravel\Mcp\Server\Transport\StdioTransport;

class McpStartCommand extends Command
{
    protected $signature = 'mcp:start';

    protected $description = 'Start BeikeShop MCP Server in Stdio mode';

    public function handle(): int
    {
        if (! env('MCP_API_KEY')) {
            $this->error('MCP_API_KEY environment variable is required.');
            $this->info('Set it in your MCP client configuration:');
            $this->info('  "env": { "MCP_API_KEY": "ak_xxxxx" }');

            return self::FAILURE;
        }

        try {
            $this->info('Starting BeikeShop MCP Server...');

            $transport = new StdioTransport(
                \Illuminate\Support\Str::uuid()->toString()
            );

            $server = new BeikeShopMcpServer($transport);
            $server->start();

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Failed to start MCP Server: ' . $e->getMessage());

            return self::FAILURE;
        }
    }
}
