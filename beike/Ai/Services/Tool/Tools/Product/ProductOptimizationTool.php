<?php

namespace Beike\Ai\Services\Tool\Tools\Product;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Product;

/**
 * 商品内容优化工具
 *
 * 使用 AI 优化商品标题、描述、SEO 信息。
 */
class ProductOptimizationTool extends BaseTool
{
    private const FIELD_ALIASES = [
        'name'    => 'title',
        'content' => 'description',
    ];

    private const GOAL_DESCRIPTIONS = [
        'seo'        => '优化搜索引擎排名，包含关键词，提高点击率',
        'conversion' => '提高转化率，突出卖点，激发购买欲望',
        'clarity'    => '提高可读性，简洁明了，易于理解',
    ];

    private const FIELD_NAMES = [
        'title'           => '商品标题',
        'description'     => '商品描述',
        'seo_title'       => 'SEO 标题',
        'seo_keywords'    => 'SEO 关键词',
        'seo_description' => 'SEO 描述',
    ];

    public function description(): string
    {
        return '仅当用户明确要求“优化/改写/润色/重写”商品文案时，才使用 AI 优化商品标题、描述、SEO 信息并提供优化建议；若只是查询当前内容，禁止使用本工具。';
    }

    public function schema($schema): array
    {
        return [
            'product_id'     => $schema->integer()->description('商品ID')->required(),
            'optimize_field' => $schema->string()
                ->description('优化字段：title, description, seo_title, seo_keywords, seo_description')
                ->enum(['title', 'description', 'seo_title', 'seo_keywords', 'seo_description'])
                ->required(),
            'optimize_fields' => $schema->array()
                ->items($schema->string()->enum(['title', 'description', 'seo_title', 'seo_keywords', 'seo_description']))
                ->description('同时优化多个字段（可选，如标题+卖点）'),
            'current_value'     => $schema->string()->description('当前值（可选，不提供则自动获取）'),
            'optimization_goal' => $schema->string()
                ->description('优化目标：seo, conversion, clarity')
                ->enum(['seo', 'conversion', 'clarity'])
                ->default('seo'),
            'apply'              => $schema->boolean()->description('是否直接应用优化结果（需要确认）')->default(false),
            'selected_optimized' => $schema->string()->description('用户最终确认要写入的优化内容（可选，存在时优先于 AI 自动生成结果）'),
        ];
    }

    protected function preConfirmationValidation(array $input): ?string
    {
        $productId = (int) ($input['product_id'] ?? 0);
        if ($productId <= 0) {
            return $this->toolResponse(false, null, '商品ID不能为空', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        if (! Product::query()->whereKey($productId)->exists()) {
            return $this->toolResponse(false, null, '商品不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return null;
    }

    /**
     * 优化建议生成属于读辅助，不应进入写确认；
     * 仅当明确 apply=true（最终写入）时才进入确认闭环。
     */
    protected function requiresConfirmation(array $input): bool
    {
        return (bool) ($input['apply'] ?? false);
    }

    /**
     * 覆盖基类策略：本工具确认是否触发，由 requiresConfirmation() 按入参决定。
     */
    protected function policyRequiresConfirmation(array $input): ?bool
    {
        return null;
    }

    protected function doHandle(array $input): mixed
    {
        $productId         = $input['product_id'];
        $goal              = $input['optimization_goal'] ?? 'seo';
        $apply             = (bool) ($input['apply'] ?? false);
        $selectedOptimized = trim((string) ($input['selected_optimized'] ?? ''));
        $fields            = $this->resolveOptimizeFields($input);

        $product = $this->findProductForOptimization($productId);
        if (! $product) {
            return $this->toolResponse(false, null, '商品不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        if (count($fields) > 1) {
            return $this->optimizeMultipleFields($product, $fields, $goal, $apply, $selectedOptimized);
        }

        $field = $fields[0] ?? 'title';

        return $this->optimizeSingleField($product, $field, $goal, $apply, $selectedOptimized, $input['current_value'] ?? null);
    }

    /**
     * @param list<string> $fields
     */
    private function optimizeMultipleFields(Product $product, array $fields, string $goal, bool $apply, string $selectedOptimized): string
    {
        if ($apply && $selectedOptimized !== '') {
            $field = $this->normalizeField((string) ($fields[0] ?? 'title'));

            return $this->applyOptimization((int) $product->id, $field, $selectedOptimized, self::FIELD_NAMES[$field] ?? '商品内容');
        }

        $items = [];
        foreach ($fields as $fieldInput) {
            $field = $this->normalizeField((string) $fieldInput);
            if ($field === '') {
                continue;
            }

            $payload = $this->buildFieldOptimizationPayload($product, $field, $goal);
            if ($payload !== null) {
                $items[] = $payload;
            }
        }

        if ($items === []) {
            return $this->toolResponse(false, null, 'AI 优化服务暂时不可用，请稍后重试', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return $this->toolResponse(true, [
            'product_id'         => (int) $product->id,
            'multi_optimization' => true,
            'items'              => $items,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_CARD);
    }

    private function optimizeSingleField(
        Product $product,
        string $field,
        string $goal,
        bool $apply,
        string $selectedOptimized,
        mixed $currentValueOverride = null
    ): string {
        $fieldName = self::FIELD_NAMES[$field] ?? '商品内容';
        $productId = (int) $product->id;

        if ($apply && $selectedOptimized !== '') {
            return $this->applyOptimization($productId, $field, $selectedOptimized, $fieldName);
        }

        $payload = $this->buildFieldOptimizationPayload($product, $field, $goal, $currentValueOverride);
        if ($payload === null) {
            return $this->toolResponse(false, null, 'AI 优化服务暂时不可用，请稍后重试', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        if ($apply && ($payload['optimized'] ?? '') !== '') {
            return $this->applyOptimization($productId, $field, (string) $payload['optimized'], $fieldName);
        }

        return $this->toolResponse(true, $payload, '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_CARD);
    }

    private function buildFieldOptimizationPayload(
        Product $product,
        string $field,
        string $goal,
        mixed $currentValueOverride = null
    ): ?array {
        $fieldName    = self::FIELD_NAMES[$field] ?? '商品内容';
        $productId    = (int) $product->id;
        $currentValue = $currentValueOverride ?? $this->getCurrentValue($product, $field);
        $prompt       = $this->buildOptimizationPrompt($field, $currentValue, $goal, $product);

        try {
            $agent = app(\Beike\Ai\Services\Agent\AgentFactory::class)->make('product-catalog');
            $agent->setInstructionsPrefix(
                '【纯文本生成模式】本次任务只需直接输出文本优化结果。禁止调用任何工具，禁止查询数据库，禁止展示商品信息。'
            );
            $response = $agent->prompt($prompt);
        } catch (\Throwable) {
            return null;
        }

        $result           = $this->parseJsonResponse((string) $response);
        $optimizedValue   = (string) ($result['optimized'] ?? '');
        $optimizedOptions = $this->normalizeOptimizedOptions($result['optimized_options'] ?? []);
        $optimizedOptions = $this->filterOptimizationCandidates($optimizedOptions, $currentValue);
        if ($optimizedValue !== '' && trim($optimizedValue) !== trim($currentValue) && ! in_array($optimizedValue, $optimizedOptions, true)) {
            array_unshift($optimizedOptions, $optimizedValue);
        }

        return [
            'product_id'        => $productId,
            'field'             => $field,
            'field_name'        => $fieldName,
            'original'          => $currentValue,
            'optimized'         => $optimizedValue,
            'optimized_options' => $optimizedOptions,
            'goal'              => $goal,
            'selection_helper'  => [
                'type'                 => 'candidate_and_manual_input',
                'write_tool'           => $this->toolName(),
                'write_action'         => 'apply_selected',
                'write_value_key'      => 'selected_optimized',
                'value_candidates_key' => 'optimized_options',
                'value_preview_key'    => 'optimized',
                'value_label'          => $fieldName,
                'candidates_label'     => '候选内容（可选其一）',
                'manual_input_label'   => '手动输入（优先）',
                'confirm_button_label' => '确认写入',
                'summary'              => '请选择候选内容或手动输入，确认后将写入业务数据。',
                'write_arguments'      => [
                    'product_id'        => $productId,
                    'optimize_field'    => $field,
                    'optimization_goal' => $goal,
                    'apply'             => true,
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function resolveOptimizeFields(array $input): array
    {
        if (! empty($input['optimize_fields']) && is_array($input['optimize_fields'])) {
            $fields = [];
            foreach ($input['optimize_fields'] as $fieldInput) {
                $field = $this->normalizeField((string) $fieldInput);
                if ($field !== '') {
                    $fields[] = $field;
                }
            }

            if ($fields !== []) {
                return array_values(array_unique($fields));
            }
        }

        $fieldInput = (string) ($input['optimize_field'] ?? '');
        $field      = $this->normalizeField($fieldInput);

        return [$field !== '' ? $field : 'title'];
    }

    protected function confirmationExtraItems(array $input): array
    {
        $productId = (int) ($input['product_id'] ?? 0);
        $field     = $this->normalizeField((string) ($input['optimize_field'] ?? ''));
        $goal      = (string) ($input['optimization_goal'] ?? 'seo');

        $fieldName = self::FIELD_NAMES[$field] ?? $field;
        $goalMap   = [
            'seo'        => 'SEO 优化',
            'conversion' => '转化提升',
            'clarity'    => '可读性提升',
        ];
        $goalName          = $goalMap[$goal] ?? $goal;
        $selectedOptimized = trim((string) ($input['selected_optimized'] ?? ''));

        $items = [
            [
                'label' => '目标商品',
                'value' => $productId > 0 ? "#{$productId}" : '未提供',
            ],
            [
                'label' => '优化字段',
                'value' => $fieldName,
            ],
            [
                'label' => '优化目标',
                'value' => $goalName,
            ],
        ];

        if ($selectedOptimized !== '') {
            $items[] = [
                'label' => '确认写入内容',
                'value' => mb_strimwidth($selectedOptimized, 0, 180, '...'),
            ];
        }

        if ($productId > 0) {
            $product = Product::query()
                ->select(['id'])
                ->with(['description:id,product_id,name'])
                ->find($productId);

            if ($product) {
                $name = trim((string) ($product->description?->name ?? ''));
                if ($name !== '') {
                    $items[0]['value'] = "#{$product->id} {$name}";
                } else {
                    $items[0]['value'] = "#{$product->id}";
                }
            }
        }

        return $items;
    }

    private function applyOptimization(int $productId, string $field, string $optimizedValue, string $fieldName): string
    {
        $product = $this->findProductForOptimization($productId);
        if ($product) {
            $currentValue = trim($this->getCurrentValue($product, $field));
            if ($currentValue !== '' && trim($optimizedValue) === $currentValue) {
                return $this->toolResponse(
                    false,
                    null,
                    "所选{$fieldName}与当前内容相同，未执行写入。请重新选择候选内容或手动输入。",
                    ToolResponseCode::BUSINESS_ERROR,
                    TypeInferenceRules::TYPE_TEXT
                );
            }
        }

        $updateInput = [
            'product_id' => $productId,
        ];

        // 映射字段到 ProductUpdateTool 的参数
        switch ($field) {
            case 'title':
                $updateInput['name'] = $optimizedValue;

                break;
            case 'description':
                $updateInput['description'] = $optimizedValue;

                break;
            case 'seo_title':
                $updateInput['meta_title'] = $optimizedValue;

                break;
            case 'seo_keywords':
                $updateInput['meta_keywords'] = $optimizedValue;

                break;
            case 'seo_description':
                $updateInput['meta_description'] = $optimizedValue;

                break;
            default:
                return $this->toolResponse(false, null, "不支持的优化字段：{$fieldName}", ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        // 调用 ProductUpdateTool 执行更新。用户已确认应用优化结果，透传确认绕过避免二次确认。
        $updateTool = app(\Beike\Ai\Services\Tool\Tools\Product\ProductUpdateTool::class);

        return $this->executeNestedTool($updateTool, $updateInput);
    }

    protected function getCurrentValue(Product $product, string $field): string
    {
        $description = $product->description;

        return match ($field) {
            'title'           => $description?->name             ?? '',
            'description'     => $description?->content          ?? '',
            'seo_title'       => $description?->meta_title       ?? '',
            'seo_keywords'    => $description?->meta_keywords    ?? '',
            'seo_description' => $description?->meta_description ?? '',
            default           => '',
        };
    }

    private function buildOptimizationPrompt(string $field, string $currentValue, string $goal, Product $product): string
    {
        $fieldName    = self::FIELD_NAMES[$field]                          ?? '商品内容';
        $categoryName = $product->categories->first()?->description?->name ?? '未分类';
        $goalText     = self::GOAL_DESCRIPTIONS[$goal]                     ?? self::GOAL_DESCRIPTIONS['seo'];
        $productName  = $product->description?->name                       ?? '';
        $productPrice = $product->masterSku?->price                        ?? $product->price;

        return <<<PROMPT
请优化以下商品的{$fieldName}：

商品信息：
- 名称：{$productName}
- 价格：¥{$productPrice}
- 分类：{$categoryName}

当前{$fieldName}：
{$currentValue}

优化目标：{$goalText}

请直接输出 JSON 格式的优化结果，不要调用任何工具，不要查询数据库，不要输出解释性段落：
```json
{
  "optimized": "优化后的内容（纯文本，不要使用 markdown 格式）",
  "optimized_options": ["候选标题1", "候选标题2", "候选标题3"]
}
```
PROMPT;
    }

    /**
     * 解析 AI 返回的 JSON 响应
     */
    private function parseJsonResponse(string $response): array
    {
        // 尝试提取 JSON 代码块
        if (preg_match('/```json\s*([\s\S]*?)\s*```/', $response, $matches)) {
            $response = $matches[1];
        }

        $data = json_decode(trim($response), true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            return $data;
        }

        // JSON 解析失败时，返回原始内容
        return [
            'optimized'         => trim($response),
            'optimized_options' => [],
        ];
    }

    private function normalizeField(string $field): string
    {
        $normalized = trim(strtolower($field));

        return self::FIELD_ALIASES[$normalized] ?? $normalized;
    }

    private function normalizeOptimizedOptions(mixed $options): array
    {
        if (! is_array($options)) {
            return [];
        }

        $result = [];
        foreach ($options as $option) {
            $text = trim((string) $option);
            if ($text === '') {
                continue;
            }
            $result[] = $text;
        }

        return array_values(array_unique($result));
    }

    /**
     * 候选列表中移除与当前值完全相同的项，避免默认选中“无变化”选项。
     *
     * @param list<string> $options
     * @return list<string>
     */
    private function filterOptimizationCandidates(array $options, string $currentValue): array
    {
        $current = trim($currentValue);
        if ($current === '') {
            return $options;
        }

        $filtered = array_values(array_filter(
            $options,
            static fn (string $option): bool => trim($option) !== $current
        ));

        return $filtered !== [] ? $filtered : $options;
    }

    private function findProductForOptimization(int $productId): ?Product
    {
        return Product::query()
            ->select(['id', 'price'])
            ->with([
                'description:id,product_id,name,content,meta_title,meta_keywords,meta_description',
                'masterSku:id,product_id,price',
                'categories:id',
                'categories.description:id,category_id,name',
            ])
            ->find($productId);
    }
}
