<?php

namespace Database\Seeders;

use Beike\Models\AiProvider;
use Illuminate\Database\Seeder;

/**
 * AI 提供商预设种子
 *
 * 将 config/ai.php 中定义的提供商自动导入数据库。
 * 幂等操作：如果已存在则跳过。
 */
class AiProviderSeeder extends Seeder
{
    /**
     * 预设提供商配置
     */
    protected array $defaultProviders = [
        'qwen' => [
            'name'       => '通义千问',
            'driver'     => 'openai',
            'protocol'   => 'openai_chat_completions',
            'api_url'    => 'https://dashscope.aliyuncs.com/compatible-mode/v1',
            'enabled'    => true,
            'sort_order' => 10,
            'models'     => [],
        ],
        'zhipu' => [
            'name'       => '智谱清言',
            'driver'     => 'openai',
            'protocol'   => 'openai_chat_completions',
            'api_url'    => 'https://open.bigmodel.cn/api/paas/v4',
            'enabled'    => true,
            'sort_order' => 20,
            'models'     => [],
        ],
        'kimi' => [
            'name'       => 'Kimi',
            'driver'     => 'openai',
            'protocol'   => 'openai_chat_completions',
            'api_url'    => 'https://api.moonshot.cn/v1',
            'enabled'    => true,
            'sort_order' => 30,
            'models'     => [],
        ],
        'openai' => [
            'name'       => 'OpenAI',
            'driver'     => 'openai',
            'protocol'   => 'openai_chat_completions',
            'api_url'    => 'https://api.openai.com/v1',
            'enabled'    => true,
            'sort_order' => 50,
            'models'     => [],
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->defaultProviders as $key => $config) {
            $provider = AiProvider::where('key', $key)->first();

            if ($provider !== null) {
                $this->command->info("提供商 [{$key}] 已存在，跳过");

                continue;
            }

            AiProvider::create([
                'key'        => $key,
                'name'       => $config['name'],
                'driver'     => $config['driver'],
                'protocol'   => $config['protocol'],
                'api_key'    => config("ai.beike_providers.{$key}.key", ''),
                'api_url'    => $config['api_url'],
                'enabled'    => $config['enabled'],
                'sort_order' => $config['sort_order'],
                'models'     => $config['models'],
                'extra'      => [],
            ]);

            $this->command->info("已创建提供商 [{$key}] - {$config['name']}");
        }

        $this->command->info('AI 提供商预设导入完成');
    }
}
