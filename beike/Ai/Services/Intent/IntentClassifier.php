<?php

namespace Beike\Ai\Services\Intent;

use Beike\Ai\Services\AiExtensionService;
use Beike\Ai\Services\AiProviderService;

abstract class IntentClassifier
{
    protected AiExtensionService $extension;

    protected AiProviderService $provider;

    public function __construct(
        AiExtensionService $extension,
        AiProviderService $provider
    ) {
        $this->extension = $extension;
        $this->provider  = $provider;
    }

    /**
     * 识别用户意图
     */
    abstract public function classify(string $userInput, array $context = []): IntentResult;

    /**
     * 获取可用工具列表描述（按场景过滤）
     */
    protected function getAvailableToolsDescription(array $context = []): string
    {
        $scene = $context['scene'] ?? null;
        if ($scene !== null && method_exists($this->extension, 'getToolsForAgent')) {
            $sceneToolNames = $this->extension->getToolsForAgent($scene);
            $tools          = [];
            foreach ($this->extension->getRegisteredTools() as $tool) {
                if (in_array($tool['name'] ?? '', $sceneToolNames, true)) {
                    $tools[] = $tool;
                }
            }
        } else {
            $tools = $this->extension->getRegisteredTools();
        }

        $lines = [];

        foreach ($tools as $tool) {
            $lines[] = sprintf(
                '- %s: %s',
                $tool['name'],
                $tool['description'] ?? '无描述'
            );
        }

        return implode("\n", $lines);
    }

    /**
     * 获取系统提示词
     */
    protected function getSystemPrompt(array $context = []): string
    {
        $toolsDescription = $this->getAvailableToolsDescription($context);
        $intentTypes      = $this->generateIntentTypes($context);

        return <<<PROMPT
你是一个意图分类专家。根据用户输入和对话历史（如果提供），判断用户的真实意图。

可用工具：
{$toolsDescription}

输出格式要求：
- intent: 意图类型（{$intentTypes}）
- confidence: 置信度（0.0-1.0）
- parameters: 参数对象
- reasoning: 判断理由
- tool_name: 推荐的工具名称

重要规则：
- 只返回纯 JSON 对象，不要有其他文字说明
- JSON 对象必须包含 intent, confidence, parameters, reasoning, tool_name 字段
- 只有在置信度 >= 0.85 时才能直接执行
- 置信度 0.60-0.85 之间需要确认
- 置信度 < 0.60 时询问更多信息
- 对话历史中已确认的意图（如前一回合的工具确认/信息收集），在当前输入为补充参数时保持原意图不变
PROMPT;
    }

    /**
     * 从已注册工具生成意图类型列表
     */
    protected function generateIntentTypes(array $context = []): string
    {
        $scene = $context['scene'] ?? null;
        if ($scene !== null && method_exists($this->extension, 'getToolsForAgent')) {
            $sceneToolNames = $this->extension->getToolsForAgent($scene);
            $allTools       = $this->extension->getRegisteredTools();
            $tools          = [];
            foreach ($allTools as $tool) {
                if (in_array($tool['name'] ?? '', $sceneToolNames, true)) {
                    $tools[] = $tool;
                }
            }
        } else {
            $tools = $this->extension->getRegisteredTools();
        }
        $intents = ['general']; // 默认意图类型

        foreach ($tools as $tool) {
            $name = $tool['name'] ?? '';
            if (empty($name)) {
                continue;
            }

            // 从工具名称推断意图类型
            // 例如: product_list -> query_product, product_create -> create_product
            $parts = explode('_', $name, 2);
            if (count($parts) === 2) {
                $action    = $parts[0];  // query, create, update, delete
                $entity    = $parts[1];  // product, order, customer
                $intents[] = $action . '_' . $entity;
            }
            $intents[] = $name;
        }

        // 去重并返回
        return implode('/', array_unique($intents));
    }
}
