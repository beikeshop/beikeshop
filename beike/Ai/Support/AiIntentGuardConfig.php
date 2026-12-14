<?php

namespace Beike\Ai\Support;

class AiIntentGuardConfig
{
    /**
     * 合并 core 配置与插件扩展的 intent_guard.numeric_routes。
     *
     * 插件通过 hook_filter('ai.intent_guard.numeric_routes', $routes) 注册场景纯数字路由。
     *
     * @return array<string, array<string, mixed>>
     */
    public static function numericRoutes(): array
    {
        $routes = (array) config('ai.intent_guard.numeric_routes', []);

        if (! self::hooksAvailable()) {
            return $routes;
        }

        return hook_filter('ai.intent_guard.numeric_routes', $routes);
    }

    /**
     * 解析当前 scene 的默认纯数字输入路由。
     */
    public static function routeForScene(?string $scene): ?array
    {
        $scene = trim((string) $scene);
        if ($scene === '') {
            return null;
        }

        $route = self::numericRoutes()[$scene] ?? null;

        return is_array($route) ? self::normalizeRoute($route) : null;
    }

    /**
     * 按对话上下文解析覆盖路由（写操作场景：纯数字 ID、「继续」触发表单等）。
     *
     * @param array<int, array<string, mixed>> $history
     * @return array{tool: string, param: string, confidence: float, context: string, reason: string, param_value: int}|null
     */
    public static function resolveContextOverrideRoute(?string $scene, string $message, array $history = []): ?array
    {
        $scene = trim((string) $scene);
        if ($scene === '') {
            return null;
        }

        $routeConfig = self::numericRoutes()[$scene] ?? null;
        if (! is_array($routeConfig)) {
            return null;
        }

        $normalizedMessage = mb_strtolower(trim($message));
        if ($normalizedMessage === '') {
            return null;
        }

        foreach ((array) ($routeConfig['context_overrides'] ?? []) as $override) {
            if (! is_array($override)) {
                continue;
            }

            if (! self::historyContainsAny($history, (array) ($override['when_history_contains'] ?? []))) {
                continue;
            }

            $whenMessageIn = array_map(
                static fn ($item) => mb_strtolower(trim((string) $item)),
                (array) ($override['when_message_in'] ?? [])
            );
            $whenNumeric = (bool) ($override['when_message_numeric'] ?? false);

            $matched = false;
            if ($whenNumeric && preg_match('/^\d{1,10}$/', $normalizedMessage) === 1) {
                $matched = true;
            } elseif ($whenMessageIn !== [] && in_array($normalizedMessage, $whenMessageIn, true)) {
                $matched = true;
            }

            if (! $matched) {
                continue;
            }

            $paramValue = null;
            if ($whenNumeric) {
                $paramValue = (int) $normalizedMessage;
            } elseif (($override['id_from_history'] ?? false) === true) {
                $paramValue = self::inferNumericIdFromHistory($history);
            }

            if ($paramValue === null || $paramValue <= 0) {
                continue;
            }

            $normalized = self::normalizeRoute($override);
            if ($normalized === null) {
                continue;
            }

            $normalized['param_value'] = $paramValue;

            return $normalized;
        }

        return null;
    }

    /**
     * 当前 scene 是否启用商品域纯数字守卫（优化承接、缺 ID 提示等）。
     */
    public static function usesProductNumericContext(?string $scene): bool
    {
        $route = self::routeForScene($scene);

        return $route !== null && ($route['context'] ?? '') === 'product';
    }

    /**
     * 写操作守卫应跳过的 scene（如客户/订单域）。
     *
     * @return list<string>
     */
    public static function guardExcludedScenes(): array
    {
        $scenes = (array) config('ai.intent_guard.guard_excluded_scenes', [
            'customer-insight',
            'order-analysis',
        ]);

        if (! self::hooksAvailable()) {
            return $scenes;
        }

        return hook_filter('ai.intent_guard.guard_excluded_scenes', $scenes);
    }

    public static function isGuardExcludedScene(?string $scene): bool
    {
        $scene = trim((string) $scene);

        return $scene !== '' && in_array($scene, self::guardExcludedScenes(), true);
    }

    /**
     * @return list<string>
     */
    public static function orderKeywords(): array
    {
        return self::mergedStringList('order_keywords', [
            '订单', '单号', '订单号', 'order', 'order#',
        ], 'ai.intent_guard.order_keywords');
    }

    /**
     * @return list<string>
     */
    public static function customerKeywords(): array
    {
        return self::mergedStringList('customer_keywords', [
            '客户', '用户', '会员', 'customer', 'customer#',
        ], 'ai.intent_guard.customer_keywords');
    }

    public static function historyContextLimit(): int
    {
        $limit = (int) config('ai.intent_guard.history_context_limit', 12);

        return $limit > 0 ? min($limit, 50) : 12;
    }

    /**
     * @return array<string, mixed>
     */
    public static function confirmationSemantics(): array
    {
        $defaults = [
            'confirm_exact'               => ['确认', '确认执行', '是', 'yes', '应用结果', '应用优化结果'],
            'confirm_max_length'          => 24,
            'cancel_exact'                => ['取消', '取消操作', '不', '否', 'no', '取消确认'],
            'cancel_fuzzy_exclude_labels' => [
                '已取消', '取消订单', '改成已取消', '改为已取消', '设为已取消',
                '已支付', '已发货', '已完成', '退款中',
            ],
            'confirm_fuzzy_exclude_patterns' => ['帮我', '请', '是否', '一下', '吗', '能不能'],
        ];

        $configured = (array) config('ai.intent_guard.confirmation_semantics', []);

        return array_merge($defaults, $configured);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function queryFieldMap(string $domain = 'product'): array
    {
        $configured = (array) config("ai.intent_guard.field_inference.{$domain}", []);
        $defaults   = self::defaultProductQueryFieldMap();

        $map = $configured !== [] ? array_merge($defaults, $configured) : $defaults;

        if (! self::hooksAvailable()) {
            return $map;
        }

        return hook_filter('ai.intent_guard.field_inference', $map);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function responseSanitizerForScene(?string $scene): ?array
    {
        $scene = trim((string) $scene);
        if ($scene === '') {
            return null;
        }

        $sanitizers = self::responseSanitizers();

        return is_array($sanitizers[$scene] ?? null) ? $sanitizers[$scene] : null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function responseSanitizers(): array
    {
        $configured = (array) config('ai.intent_guard.response_sanitizers', []);
        $sanitizers = $configured !== [] ? $configured : self::defaultResponseSanitizers();

        if (! self::hooksAvailable()) {
            return $sanitizers;
        }

        return hook_filter('ai.intent_guard.response_sanitizers', $sanitizers);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function writeIntentKeywords(string $domain = 'product'): array
    {
        $configured = (array) config("ai.intent_guard.write_intent_keywords.{$domain}", []);
        $defaults   = self::defaultProductWriteIntentKeywords();

        $keywords = $configured !== [] ? array_merge($defaults, $configured) : $defaults;

        if (! self::hooksAvailable()) {
            return $keywords;
        }

        return hook_filter('ai.intent_guard.write_intent_keywords', $keywords);
    }

    /**
     * @return list<string>
     */
    public static function missingIdPrompts(): array
    {
        return self::mergedStringList('missing_id_prompts', [
            '缺少商品id',
            '请直接提供商品id',
            '提供商品id',
            '商品id不能为空',
            '商品 id 不能为空',
        ], 'ai.intent_guard.missing_id_prompts');
    }

    /**
     * @return list<string>
     */
    public static function vagueProductReferences(): array
    {
        return self::mergedStringList('vague_product_references', [
            '某个商品', '某个', '这个商品', '该商品',
        ], 'ai.intent_guard.vague_product_references');
    }

    /**
     * @return array<string, list<string>>
     */
    private static function defaultProductQueryFieldMap(): array
    {
        return [
            'description' => ['商品描述', '当前描述', '描述是什么', '看描述', '查看描述', '给我描述', '描述'],
            'name'        => ['商品标题', '当前标题', '标题是什么', '商品名称', '当前名称', '名称是什么', '标题', '名称'],
            'price'       => ['商品价格', '当前价格', '价格是多少', '售价多少', '卖多少钱', '价格', '售价'],
            'quantity'    => ['商品库存', '当前库存', '库存是多少', '还有多少库存', '库存还有多少', '库存'],
            'active'      => ['上架状态', '是否上架', '当前状态', '在售吗', '是否在售', '状态'],
            'sku'         => ['商品sku', 'sku是什么', '货号', '商品货号', 'sku'],
            'images'      => ['商品图片', '图片列表', '商品图', '图片', '主图'],
            'brand'       => ['商品品牌', '品牌是什么', '当前品牌', '品牌'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function defaultResponseSanitizers(): array
    {
        return [
            'product-catalog' => [
                'optimization_phrases' => ['优化', '改写', '润色', '重写', '生成方案', '优化方案'],
                'query_phrases'        => ['查询', '详情', '描述', '标题', '价格', '库存', '状态', '商品信息', '商品资料'],
                'forbidden_phrases'    => [
                    '已为您准备就绪的优化方案',
                    '核心问题诊断',
                    '你只需一句指令',
                    '确认更新描述',
                    'Clarity版',
                    'Conversion版',
                    'SEO版',
                ],
            ],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private static function defaultProductWriteIntentKeywords(): array
    {
        return [
            'optimize'         => ['优化', '改写', '润色', '重写', '生成文案', '优化文案'],
            'mutation'         => ['修改', '更新', '删除', '移除', '删掉', '下架', '停售', '上架', '新增', '创建', '保存', '写入', '应用', '改成', '改为', '设为', '设置为'],
            'delete'           => ['删除', '移除', '删掉', '清除'],
            'delete_exclude'   => ['下架', '停售', '下线', '禁用'],
            'update'           => ['修改', '更新', '编辑', '调整', '改成', '改为', '设为', '设置', '上架', '下架', '停售', '启用', '禁用', '开售', '发布', '上线', '下线'],
            'create_explicit'  => ['新增商品', '创建商品', '新建商品', '添加商品', '录入商品'],
            'create_actions'   => ['新增', '创建', '新建', '添加'],
            'create_entity'    => ['商品'],
            'detail_query'     => ['商品详情', '详情', '查看商品', '商品信息', '商品资料'],
            'optimize_context' => ['优化', '改写', '润色', '重写', '生成文案', '优化文案'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function mergedStringList(string $configKey, array $defaults, string $hookName): array
    {
        $configured = config("ai.intent_guard.{$configKey}");
        $items      = is_array($configured) && $configured !== [] ? $configured : $defaults;

        if (! self::hooksAvailable()) {
            return $items;
        }

        return hook_filter($hookName, $items);
    }

    /**
     * 从最近对话中提取首个有效数字 ID（用户与助手消息均扫描）。
     *
     * @param array<int, array<string, mixed>> $history
     */
    public static function inferNumericIdFromHistory(array $history): ?int
    {
        for ($i = count($history) - 1; $i >= 0; $i--) {
            if (! is_array($history[$i])) {
                continue;
            }

            $content = (string) ($history[$i]['content'] ?? '');
            if ($content === '') {
                continue;
            }

            if (preg_match('/(?<!\d)(\d{1,10})(?!\d)/u', $content, $matches) !== 1) {
                continue;
            }

            $id = (int) ($matches[1] ?? 0);

            if ($id > 0) {
                return $id;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $route
     * @return array{tool: string, param: string, confidence: float, context: string, reason: string}|null
     */
    public static function normalizeRoute(array $route): ?array
    {
        $tool  = trim((string) ($route['tool'] ?? ''));
        $param = trim((string) ($route['param'] ?? ''));

        if ($tool === '' || $param === '') {
            return null;
        }

        return [
            'tool'       => $tool,
            'param'      => $param,
            'confidence' => (float) ($route['confidence'] ?? 0.97),
            'context'    => trim((string) ($route['context'] ?? '')),
            'reason'     => trim((string) ($route['reason'] ?? '')),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $history
     * @param array<int, string>               $phrases
     */
    private static function historyContainsAny(array $history, array $phrases): bool
    {
        if ($phrases === []) {
            return false;
        }

        $text = self::collectHistoryText($history);
        if ($text === '') {
            return false;
        }

        foreach ($phrases as $phrase) {
            $phrase = mb_strtolower(trim((string) $phrase));
            if ($phrase !== '' && mb_strpos($text, $phrase) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, array<string, mixed>> $history
     */
    private static function collectHistoryText(array $history): string
    {
        $parts = [];

        foreach ($history as $message) {
            if (! is_array($message)) {
                continue;
            }

            $content = trim((string) ($message['content'] ?? ''));
            if ($content !== '') {
                $parts[] = mb_strtolower($content);
            }
        }

        return implode("\n", $parts);
    }

    private static function hooksAvailable(): bool
    {
        if (! function_exists('hook_filter')) {
            return false;
        }

        try {
            return \Illuminate\Support\Facades\Facade::getFacadeRoot() !== null;
        } catch (\Throwable) {
            return false;
        }
    }
}
