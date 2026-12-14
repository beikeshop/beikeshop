<?php

namespace App\Console\Commands;

use Beike\Ai\Services\AiExtensionService;
use Illuminate\Console\Command;

class TestAiChat extends Command
{
    protected $signature = 'test:ai-chat {message? : 要测试的消息内容}';

    protected $description = '测试 AI Agent 聊天功能（使用 Ollama 本地模型）';

    public function handle(AiExtensionService $ai): int
    {
        $this->info('🤖 BeikeShop AI Agent 测试');
        $this->line('');

        // 1. 检查 Agent 注册
        $this->info('[1/4] 检查 Agent 注册状态...');
        $scenes = ['admin', 'supervisor'];
        foreach ($scenes as $scene) {
            $status = $ai->hasAgent($scene) ? '✅' : '❌';
            $this->line("  {$status} {$scene}");
        }

        // 2. 检查工具注册
        $this->line('');
        $this->info('[2/4] 检查工具注册状态...');
        $tools = [
            'product_list', 'product_detail', 'product_create',
            'product_update', 'product_delete',
        ];
        foreach ($tools as $tool) {
            $status = $ai->hasTool($tool) ? '✅' : '❌';
            $this->line("  {$status} {$tool}");
        }

        // 3. 检查 Ollama 连接
        $this->line('');
        $this->info('[3/4] 检查 Ollama 连接...');
        $ollamaUrl = config('ai.providers.ollama.url', 'http://localhost:11434');
        $response  = @file_get_contents("{$ollamaUrl}/api/tags");
        if ($response) {
            $data   = json_decode($response, true);
            $models = $data['models'] ?? [];
            $this->line("  ✅ Ollama 连接成功 ({$ollamaUrl})");
            $this->line('  📦 可用模型:');
            foreach ($models as $model) {
                $this->line("     - {$model['name']}");
            }
        } else {
            $this->error("  ❌ 无法连接 Ollama ({$ollamaUrl})");
            $this->line('  请先运行: ollama serve');

            return Command::FAILURE;
        }

        // 4. 实际测试 Agent 对话
        $message = $this->argument('message') ?: '你好，请用一句话介绍你自己';
        $this->line('');
        $this->info("[4/4] 实际对话测试 - 消息: \"{$message}\"");
        $this->line('');

        try {
            $agent = $ai->agent('admin');
            $agent->forUser(null);
            $response = $agent->prompt($message);
            $this->info('🤖 Agent 回复:');
            $this->line((string) $response);
            $this->line('');
            $this->info('✅ 测试通过！AI Agent 运行正常。');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('❌ Agent 调用失败: ' . $e->getMessage());

            return Command::FAILURE;
        }
    }
}
