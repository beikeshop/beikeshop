<?php

namespace Beike\Ai\Services\Intent;

use Beike\Ai\Support\AiIntentGuardConfig;
use Beike\Ai\Support\AiToolFlowConfig;

/**
 * 意图守卫：查询/写操作路由保护、字段与 ID 推断。
 * 配置见 config/ai.php intent_guard.* 与 AiIntentGuardConfig。
 */
class IntentGuardService
{
    /**
     * 对查询类回复做后置净化，去除不该出现的优化话术。
     */
    public function sanitizeResponseText(string $scene, string $userMessage, string $text): string
    {
        $sanitizer = AiIntentGuardConfig::responseSanitizerForScene($scene);
        if ($sanitizer === null) {
            return $text;
        }

        if (! $this->isQueryWithoutOptimizationRequest($userMessage, $sanitizer)) {
            return $text;
        }

        $forbiddenPhrases = (array) ($sanitizer['forbidden_phrases'] ?? []);

        $firstPos = null;
        foreach ($forbiddenPhrases as $phrase) {
            $pos = mb_strpos($text, $phrase);
            if ($pos !== false && ($firstPos === null || $pos < $firstPos)) {
                $firstPos = $pos;
            }
        }

        if ($firstPos === null) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $firstPos));
    }

    /**
     * 判断用户是否为“只查询，不要优化”的意图。
     */
    private function isQueryWithoutOptimizationRequest(string $message, ?array $sanitizer = null): bool
    {
        $normalized = mb_strtolower(trim($message));
        if ($normalized === '') {
            return false;
        }

        $sanitizer           = $sanitizer ?? AiIntentGuardConfig::responseSanitizerForScene('product-catalog') ?? [];
        $optimizationPhrases = (array) ($sanitizer['optimization_phrases'] ?? []);
        $queryPhrases        = (array) ($sanitizer['query_phrases'] ?? []);

        $hasOptimizationIntent = $this->containsAnyPhrase($normalized, $optimizationPhrases);
        if ($hasOptimizationIntent) {
            return false;
        }

        return $this->containsAnyPhrase($normalized, $queryPhrases)
            || preg_match('/^\d+$/', $normalized) === 1;
    }

    /**
     * 仅基于规则守卫推断意图（不调用 LLM 分类器）。
     *
     * 用于「N 商品详情」等强规则场景：即使 classify 失败也不应回退 Agent 输出 Markdown。
     */
    public function buildGuardOnlyIntentResult(string $message, array $history = [], ?string $scene = null): \Beike\Ai\Services\Intent\IntentResult
    {
        return $this->applyToolGuard(
            new \Beike\Ai\Services\Intent\IntentResult(
                intent: 'general',
                confidence: 0.0,
                parameters: [],
                reasoning: 'guard-only',
                toolName: null,
            ),
            $message,
            $history,
            $scene
        );
    }

    /**
     * 在工具执行前做意图守门，避免查询被误路由到写操作工具。
     */
    public function applyToolGuard(\Beike\Ai\Services\Intent\IntentResult $intentResult, string $message, array $history = [], ?string $scene = null): \Beike\Ai\Services\Intent\IntentResult
    {
        $normalized = mb_strtolower(trim($message));
        if ($normalized === '') {
            return $intentResult;
        }

        if ($orderStatusUpdateResult = $this->resolveOrderStatusUpdateIntent($intentResult, $normalized, $history)) {
            return $orderStatusUpdateResult;
        }

        if ($customerWriteResult = $this->resolveCustomerWriteFollowUpIntent($intentResult, $normalized, $history, $scene)) {
            return $customerWriteResult;
        }

        if ($refundWriteResult = $this->resolveRefundWriteFollowUpIntent($intentResult, $normalized, $history)) {
            return $refundWriteResult;
        }

        if ($wishlistWriteResult = $this->resolveCustomerWishlistWriteFollowUpIntent($intentResult, $normalized, $history)) {
            return $wishlistWriteResult;
        }

        if ($this->containsAnyPhrase($normalized, AiIntentGuardConfig::orderKeywords())) {
            return $intentResult;
        }

        $scene = trim((string) ($scene ?? ''));
        if ($contextRoute = AiIntentGuardConfig::resolveContextOverrideRoute($scene, $normalized, $history)) {
            return $this->buildNumericRouteIntentResult(
                $intentResult,
                $contextRoute,
                (int) ($contextRoute['param_value'] ?? 0)
            );
        }

        $extractedProductId = $this->extractLabeledProductIdFromMessage($normalized);
        if ($extractedProductId === null) {
            $extractedProductId = $this->extractProductIdFromMessage($normalized);
        }
        if ($this->messageHasProductFieldValueOnly($normalized)) {
            $extractedProductId = $this->inferProductIdFromRecentHistory($history);
        } elseif ($extractedProductId === null) {
            $extractedProductId = $this->inferProductIdFromRecentHistory($history);
        }

        $writeKeywords = AiIntentGuardConfig::writeIntentKeywords();
        $queryFieldMap = AiIntentGuardConfig::queryFieldMap();

        $isDetailQuery = $this->containsAnyPhrase($normalized, (array) ($writeKeywords['detail_query'] ?? []));

        $isOptimizationIntent  = $this->containsAnyPhrase($normalized, (array) ($writeKeywords['optimize'] ?? []));
        $isMutationIntent      = $this->containsAnyPhrase($normalized, (array) ($writeKeywords['mutation'] ?? []));
        $isProductDeleteIntent = $this->isProductDeleteIntent($normalized);
        $isProductUpdateIntent = $this->isProductUpdateIntent($normalized);

        // 优化意图优先级高于详情规则：避免“优化+商品ID+标题”被误路由到 product_detail。
        if ($isOptimizationIntent) {
            $optimizeFields = $this->inferOptimizeFieldsFromMessage($normalized);
            $params         = is_array($intentResult->parameters) ? $intentResult->parameters : [];

            if ($extractedProductId !== null) {
                $params['product_id'] = (int) ($params['product_id'] ?? $extractedProductId);
            }

            // 兼容被误路由到 product_detail 的场景：统一纠正到 product_optimization。
            if (isset($params['fields']) && ! isset($params['optimize_field'])) {
                $params['optimize_field'] = $this->mapDetailFieldToOptimizeField((string) $params['fields']);
            }

            if (! isset($params['optimize_field']) || ! is_string($params['optimize_field']) || trim($params['optimize_field']) === '') {
                $params['optimize_field'] = $optimizeFields[0] ?? 'title';
            }

            if (count($optimizeFields) > 1) {
                $params['optimize_fields'] = $optimizeFields;
            }

            return $this->buildProductOptimizationIntentResult(
                $intentResult,
                $params,
                'guard: 优化意图强制路由 product_optimization'
            );
        }

        $isProductCreateIntent = $this->containsAnyPhrase($normalized, (array) ($writeKeywords['create_explicit'] ?? []))
            || (
                $this->containsAnyPhrase($normalized, (array) ($writeKeywords['create_actions'] ?? []))
                && $this->containsAnyPhrase($normalized, (array) ($writeKeywords['create_entity'] ?? []))
            );

        if ($isProductCreateIntent && $extractedProductId === null) {
            $params = is_array($intentResult->parameters) ? $intentResult->parameters : [];

            return new \Beike\Ai\Services\Intent\IntentResult(
                intent: $intentResult->intent,
                confidence: max((float) $intentResult->confidence, 0.97),
                parameters: $params,
                reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 创建商品意图强制路由 product_create'),
                toolName: 'product_create',
            );
        }

        if ($isProductDeleteIntent && $extractedProductId !== null) {
            $scene = trim((string) ($scene ?? ''));
            if (! AiIntentGuardConfig::isGuardExcludedScene($scene)) {
                $params               = is_array($intentResult->parameters) ? $intentResult->parameters : [];
                $params['product_id'] = $extractedProductId;

                return new \Beike\Ai\Services\Intent\IntentResult(
                    intent: $intentResult->intent,
                    confidence: max((float) $intentResult->confidence, 0.97),
                    parameters: $params,
                    reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 删除商品意图强制路由 product_delete'),
                    toolName: 'product_delete',
                );
            }
        }

        if ($classifiedMutationResult = $this->resolveClassifiedProductMutationIntent(
            $intentResult,
            $normalized,
            $extractedProductId,
            $scene
        )) {
            return $classifiedMutationResult;
        }

        if ($analyticsMetric = $this->resolveProductAnalyticsListMetric($normalized)) {
            $params           = is_array($intentResult->parameters) ? $intentResult->parameters : [];
            $params['metric'] = $analyticsMetric;
            if ($analyticsMetric === 'low_stock') {
                $params['threshold'] = (int) ($params['threshold'] ?? config('ai.notifications.low_stock_threshold', 10));
            }

            return new \Beike\Ai\Services\Intent\IntentResult(
                intent: $intentResult->intent,
                confidence: max((float) $intentResult->confidence, 0.97),
                parameters: $params,
                reasoning: trim(($intentResult->reasoning ?: '') . " | guard: 商品分析列表查询强制路由 product_analytics(metric={$analyticsMetric})"),
                toolName: 'product_analytics',
            );
        }

        // 强规则：当同一句同时包含商品ID与字段短词时，直接走字段查询，避免落回泛化对话
        if ($extractedProductId !== null && ! $isMutationIntent && ! $isProductUpdateIntent && ! $isProductDeleteIntent) {
            foreach ($queryFieldMap as $field => $phrases) {
                if ($this->containsAnyPhrase($normalized, $phrases)) {
                    $params               = is_array($intentResult->parameters) ? $intentResult->parameters : [];
                    $params['product_id'] = $extractedProductId;
                    $params['fields']     = $field;

                    return new \Beike\Ai\Services\Intent\IntentResult(
                        intent: $intentResult->intent,
                        confidence: max((float) $intentResult->confidence, 0.99),
                        parameters: $params,
                        reasoning: trim(($intentResult->reasoning ?: '') . " | guard: ID+字段短词强制路由 product_detail(fields={$field})"),
                        toolName: 'product_detail',
                    );
                }
            }
        }

        if ($extractedProductId !== null && preg_match('/^\d{1,10}$/', $normalized) === 1) {
            $scene = trim((string) ($scene ?? ''));

            if ($numericRouteResult = $this->resolvePureNumericIntent(
                $intentResult,
                $extractedProductId,
                $scene,
                $history
            )) {
                return $numericRouteResult;
            }
        }

        if ($isProductUpdateIntent && $extractedProductId !== null) {
            $scene = trim((string) ($scene ?? ''));
            if (AiIntentGuardConfig::isGuardExcludedScene($scene)) {
                return $intentResult;
            }

            $params               = is_array($intentResult->parameters) ? $intentResult->parameters : [];
            $params['product_id'] = $extractedProductId;
            $params               = $this->mergeProductUpdateParameters($normalized, $params);

            if (! $this->hasProductUpdateFields($params)) {
                return $intentResult;
            }

            return new \Beike\Ai\Services\Intent\IntentResult(
                intent: $intentResult->intent,
                confidence: max((float) $intentResult->confidence, 0.95),
                parameters: $params,
                reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 更新商品意图强制路由 product_update'),
                toolName: 'product_update',
            );
        }

        if ($isDetailQuery) {
            $params = is_array($intentResult->parameters) ? $intentResult->parameters : [];
            if ($extractedProductId !== null) {
                $params['product_id'] = $extractedProductId;
            }

            return new \Beike\Ai\Services\Intent\IntentResult(
                intent: $intentResult->intent,
                confidence: max((float) $intentResult->confidence, 0.95),
                parameters: $params,
                reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 商品详情查询强制路由 product_detail'),
                toolName: 'product_detail',
            );
        }

        $forcedField = null;
        foreach ($queryFieldMap as $field => $phrases) {
            if ($this->containsAnyPhrase($normalized, $phrases)) {
                $forcedField = $field;

                break;
            }
        }

        if ($forcedField !== null) {
            $params           = is_array($intentResult->parameters) ? $intentResult->parameters : [];
            $params['fields'] = $forcedField;
            if ($extractedProductId !== null) {
                $params['product_id'] = $extractedProductId;
            }

            return new \Beike\Ai\Services\Intent\IntentResult(
                intent: $intentResult->intent,
                confidence: max((float) $intentResult->confidence, 0.95),
                parameters: $params,
                reasoning: trim(($intentResult->reasoning ?: '') . " | guard: 字段查询强制路由 product_detail(fields={$forcedField})"),
                toolName: 'product_detail',
            );
        }

        return $intentResult;
    }

    /**
     * 纯数字输入路由：商品域守卫（优化/缺 ID）→ 场景配置路由 → 不强制（返回 null）。
     */
    private function resolvePureNumericIntent(
        \Beike\Ai\Services\Intent\IntentResult $intentResult,
        int $extractedId,
        string $scene,
        array $history
    ): ?\Beike\Ai\Services\Intent\IntentResult {
        if (AiIntentGuardConfig::usesProductNumericContext($scene)) {
            $lastAssistant = '';
            for ($i = count($history) - 1; $i >= 0; $i--) {
                $role = (string) ($history[$i]['role'] ?? '');
                if ($role === 'assistant') {
                    $lastAssistant = mb_strtolower((string) ($history[$i]['content'] ?? ''));

                    break;
                }
            }

            $optimizationContext    = $this->inferOptimizationContextFromHistory($history);
            $missingProductIdPrompt = $lastAssistant !== '' && $this->assistantPromptsForMissingProductId($lastAssistant);

            if ($optimizationContext !== null) {
                $params                   = is_array($intentResult->parameters) ? $intentResult->parameters : [];
                $params['product_id']     = $extractedId;
                $params['optimize_field'] = $optimizationContext['optimize_field'];
                if (! empty($optimizationContext['optimize_fields'])) {
                    $params['optimize_fields'] = $optimizationContext['optimize_fields'];
                }

                return $this->buildProductOptimizationIntentResult(
                    $intentResult,
                    $params,
                    $missingProductIdPrompt
                        ? 'guard: 纯数字回复承接优化缺ID提示，强制路由 product_optimization'
                        : 'guard: 纯数字回复承接优化上下文，强制路由 product_optimization'
                );
            }

            if ($missingProductIdPrompt) {
                $forcedField = $this->inferFieldFromRecentHistory($history);
                $extraParams = [];
                if ($forcedField !== null) {
                    $extraParams['fields'] = $forcedField;
                }

                return $this->buildNumericRouteIntentResult(
                    $intentResult,
                    [
                        'tool'       => 'product_detail',
                        'param'      => 'product_id',
                        'confidence' => 0.98,
                        'context'    => 'product',
                        'reason'     => 'guard: 纯数字回复承接上一轮缺ID提示，路由 {tool}',
                    ],
                    $extractedId,
                    $extraParams
                );
            }
        }

        $sceneRoute = AiIntentGuardConfig::routeForScene($scene);
        if ($sceneRoute === null) {
            return null;
        }

        $extraParams = [];
        if ($sceneRoute['tool'] === 'product_detail') {
            $forcedField = $this->inferFieldFromRecentHistory($history);
            if ($forcedField !== null) {
                $extraParams['fields'] = $forcedField;
            }
        }

        return $this->buildNumericRouteIntentResult($intentResult, $sceneRoute, $extractedId, $extraParams);
    }

    /**
     * @param array{tool: string, param: string, confidence: float, context: string, reason: string} $route
     * @param array<string, mixed>                                                                   $extraParams
     */
    private function buildNumericRouteIntentResult(
        \Beike\Ai\Services\Intent\IntentResult $intentResult,
        array $route,
        int $extractedId,
        array $extraParams = []
    ): \Beike\Ai\Services\Intent\IntentResult {
        $params                  = is_array($intentResult->parameters) ? $intentResult->parameters : [];
        $params[$route['param']] = $extractedId;
        if ($extraParams !== []) {
            $params = array_merge($params, $extraParams);
        }

        $reasonTemplate = $route['reason'] !== ''
            ? $route['reason']
            : 'guard: 纯数字输入路由 {tool}({param}={id})';

        $reason = str_replace(
            ['{id}', '{tool}', '{param}'],
            [(string) $extractedId, $route['tool'], $route['param']],
            $reasonTemplate
        );

        return new \Beike\Ai\Services\Intent\IntentResult(
            intent: $intentResult->intent,
            confidence: max((float) $intentResult->confidence, (float) $route['confidence']),
            parameters: $params,
            reasoning: trim(($intentResult->reasoning ?: '') . ' | ' . $reason),
            toolName: $route['tool'],
        );
    }

    /**
     * 从最近用户历史中推断字段名（如 price/description）。
     */
    private function inferFieldFromRecentHistory(array $history): ?string
    {
        $queryFieldMap = AiIntentGuardConfig::queryFieldMap();

        for ($i = count($history) - 1; $i >= 0; $i--) {
            $role = (string) ($history[$i]['role'] ?? '');
            if ($role !== 'user') {
                continue;
            }

            $content = mb_strtolower((string) ($history[$i]['content'] ?? ''));
            foreach ($queryFieldMap as $field => $phrases) {
                if ($this->containsAnyPhrase($content, $phrases)) {
                    return $field;
                }
            }
        }

        return null;
    }

    /**
     * 从最近对话中推断商品 ID（含助手确认文案「商品 #58」）。
     */
    private function inferProductIdFromRecentHistory(array $history): ?int
    {
        for ($i = count($history) - 1; $i >= 0; $i--) {
            $content = trim((string) ($history[$i]['content'] ?? ''));
            if ($content === '') {
                continue;
            }

            $labeled = $this->extractLabeledProductIdFromMessage($content);
            if ($labeled !== null) {
                return $labeled;
            }

            $role = (string) ($history[$i]['role'] ?? '');
            if ($role !== 'user' && ! $this->messageReferencesProduct($content)) {
                continue;
            }

            $productId = $this->extractProductIdFromMessage(mb_strtolower($content));
            if ($productId !== null && ($role === 'user' || $this->messageReferencesProduct($content))) {
                return $productId;
            }
        }

        return null;
    }

    /**
     * 从带商品语境的标签中提取 ID（如「商品 #58」「id=58 的商品」）。
     */
    private function extractLabeledProductIdFromMessage(string $message): ?int
    {
        if (preg_match('/商品\s*#?\s*(\d{1,10})(?!\d)/u', $message, $matches) === 1) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 ? $id : null;
        }

        if (preg_match('/product[_\s-]*id\s*[=:#]?\s*(\d{1,10})(?!\d)/iu', $message, $matches) === 1) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 ? $id : null;
        }

        if (
            $this->messageReferencesProduct($message)
            && preg_match('/\bid\s*[=:#]\s*(\d{1,10})(?!\d)/iu', $message, $matches) === 1
        ) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 ? $id : null;
        }

        return null;
    }

    private function messageReferencesProduct(string $message): bool
    {
        if ($this->containsAnyPhrase(mb_strtolower($message), ['商品', 'product', 'sku', '货品'])) {
            return true;
        }

        return preg_match('/商品\s*#?\d+/u', $message) === 1;
    }

    /**
     * 消息是否主要为字段新值（如「价格改成 199」），数字应视为字段值而非商品 ID。
     */
    private function messageHasProductFieldValueOnly(string $message): bool
    {
        if ($this->messageReferencesProduct($message)) {
            return false;
        }

        if ($this->extractLabeledProductIdFromMessage($message) !== null) {
            return false;
        }

        $fieldPhrases = ['价格改为', '价格改成', '售价改为', '售价改成', '库存改为', '库存改成', '标题改为', '标题改成', '描述改为', '描述改成'];

        return $this->containsAnyPhrase($message, $fieldPhrases)
            || (
                $this->isProductUpdateIntent($message)
                && preg_match('/(?:改为|改成|设为|设置为|更新为|修改为)\s*[：:\s]*\d/u', $message) === 1
            );
    }

    /**
     * 判断消息是否包含任意关键短语。
     */
    private function containsAnyPhrase(string $message, array $phrases): bool
    {
        foreach ($phrases as $phrase) {
            if ($phrase !== '' && str_contains($message, mb_strtolower($phrase))) {
                return true;
            }
        }

        return false;
    }

    /**
     * 从消息中提取商品 ID（首个数字片段）。
     */
    private function extractProductIdFromMessage(string $message): ?int
    {
        if (! preg_match('/(?<!\d)(\d{1,10})(?!\d)/u', $message, $matches)) {
            return null;
        }

        $id = (int) ($matches[1] ?? 0);

        return $id > 0 ? $id : null;
    }

    /**
     * 保留分类器已识别且与当前消息一致的写操作工具，避免被通用守卫覆盖。
     */
    private function resolveClassifiedProductMutationIntent(
        \Beike\Ai\Services\Intent\IntentResult $intentResult,
        string $message,
        ?int $extractedProductId,
        ?string $scene = null
    ): ?\Beike\Ai\Services\Intent\IntentResult {
        $toolName = trim((string) ($intentResult->toolName ?? ''));
        if ($toolName === '' || $extractedProductId === null) {
            return null;
        }

        $scene = trim((string) ($scene ?? ''));
        if (AiIntentGuardConfig::isGuardExcludedScene($scene)) {
            return null;
        }

        $params               = is_array($intentResult->parameters) ? $intentResult->parameters : [];
        $params['product_id'] = (int) ($params['product_id'] ?? $extractedProductId);

        if ($toolName === 'product_delete' && $this->isProductDeleteIntent($message)) {
            return new \Beike\Ai\Services\Intent\IntentResult(
                intent: $intentResult->intent,
                confidence: max((float) $intentResult->confidence, 0.95),
                parameters: $params,
                reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 保留分类器 product_delete 路由'),
                toolName: 'product_delete',
            );
        }

        if ($toolName === 'product_update' && $this->isProductUpdateIntent($message)) {
            $params = $this->mergeProductUpdateParameters($message, $params);
            if (! $this->hasProductUpdateFields($params)) {
                return null;
            }

            return new \Beike\Ai\Services\Intent\IntentResult(
                intent: $intentResult->intent,
                confidence: max((float) $intentResult->confidence, 0.95),
                parameters: $params,
                reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 保留分类器 product_update 路由'),
                toolName: 'product_update',
            );
        }

        return null;
    }

    /**
     * 判断是否为商品删除意图（排除“下架/停售”等状态变更语义）。
     */
    private function isProductDeleteIntent(string $message): bool
    {
        $keywords = AiIntentGuardConfig::writeIntentKeywords();

        if (! $this->containsAnyPhrase($message, (array) ($keywords['delete'] ?? []))) {
            return false;
        }

        return ! $this->containsAnyPhrase($message, (array) ($keywords['delete_exclude'] ?? []));
    }

    /**
     * 判断是否为商品更新意图（含上下架状态变更）。
     */
    private function isProductUpdateIntent(string $message): bool
    {
        $keywords = AiIntentGuardConfig::writeIntentKeywords();

        return $this->containsAnyPhrase($message, (array) ($keywords['update'] ?? []));
    }

    /**
     * 从消息中推断 product_update 可执行参数。
     */
    private function mergeProductUpdateParameters(string $message, array $params): array
    {
        if ($this->containsAnyPhrase($message, ['下架', '停售', '下线', '禁用'])) {
            $params['active'] = false;
        } elseif ($this->containsAnyPhrase($message, ['上架', '启用', '开售', '发布', '上线'])) {
            $params['active'] = true;
        }

        foreach ([
            'name'        => ['商品标题', '标题改为', '名称改为', '改名为', '标题', '名称'],
            'description' => ['商品描述', '描述改为', '描述'],
            'price'       => ['价格改为', '售价改为', '价格', '售价'],
            'quantity'    => ['库存改为', '库存'],
        ] as $field => $phrases) {
            if (array_key_exists($field, $params) || ! $this->containsAnyPhrase($message, $phrases)) {
                continue;
            }

            $value = $this->extractProductUpdateFieldValue($message, $field);
            if ($value !== null) {
                $params[$field] = $value;
            }
        }

        return $params;
    }

    /**
     * 判断 product_update 是否携带至少一个可写字段。
     */
    private function hasProductUpdateFields(array $params): bool
    {
        foreach (['name', 'description', 'meta_title', 'meta_keywords', 'meta_description', 'price', 'quantity', 'active'] as $field) {
            if (array_key_exists($field, $params)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 从自然语言中提取常见字段的新值。
     */
    private function extractProductUpdateFieldValue(string $message, string $field): mixed
    {
        $patterns = match ($field) {
            'name' => [
                '/(?:标题|名称)(?:改为|改成|设为|设置为|更新为|修改为)?[：:\s]*[「"“]?(.+?)[」"”]?$/u',
            ],
            'description' => [
                '/(?:描述|详情)(?:改为|改成|设为|设置为|更新为|修改为)?[：:\s]*[「"“]?(.+?)[」"”]?$/u',
            ],
            'price' => [
                '/(?:价格|售价)(?:改为|改成|设为|设置为|更新为|修改为)?[：:\s]*([0-9]+(?:\.[0-9]+)?)/u',
            ],
            'quantity' => [
                '/(?:库存)(?:改为|改成|设为|设置为|更新为|修改为)?[：:\s]*([0-9]+)/u',
            ],
            default => [],
        };

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message, $matches) !== 1) {
                continue;
            }

            $value = trim((string) ($matches[1] ?? ''));
            if ($value === '') {
                continue;
            }

            return match ($field) {
                'price'    => (float) $value,
                'quantity' => (int) $value,
                default    => $value,
            };
        }

        return null;
    }

    /**
     * 构建 product_optimization 路由结果（默认仅生成建议，不直接写入）。
     */
    private function buildProductOptimizationIntentResult(
        \Beike\Ai\Services\Intent\IntentResult $intentResult,
        array $params,
        string $reasonSuffix
    ): \Beike\Ai\Services\Intent\IntentResult {
        if (! array_key_exists('apply', $params)) {
            $params['apply'] = false;
        }

        $fieldSummary = $params['optimize_field'] ?? 'title';
        if (! empty($params['optimize_fields']) && is_array($params['optimize_fields'])) {
            $fieldSummary = implode(',', $params['optimize_fields']);
        }

        return new \Beike\Ai\Services\Intent\IntentResult(
            intent: $intentResult->intent,
            confidence: max((float) $intentResult->confidence, 0.97),
            parameters: $params,
            reasoning: trim(($intentResult->reasoning ?: '') . " | {$reasonSuffix}(optimize_field={$fieldSummary})"),
            toolName: 'product_optimization',
        );
    }

    /**
     * 从最近用户消息推断是否处于商品优化上下文。
     */
    private function inferOptimizationContextFromHistory(array $history): ?array
    {
        for ($i = count($history) - 1; $i >= 0; $i--) {
            $role = (string) ($history[$i]['role'] ?? '');
            if ($role !== 'user') {
                continue;
            }

            $content = mb_strtolower((string) ($history[$i]['content'] ?? ''));
            if (! $this->containsAnyPhrase($content, (array) (AiIntentGuardConfig::writeIntentKeywords()['optimize_context'] ?? []))) {
                continue;
            }

            $fields  = $this->inferOptimizeFieldsFromMessage($content);
            $context = [
                'optimize_field' => $fields[0] ?? 'title',
            ];
            if (count($fields) > 1) {
                $context['optimize_fields'] = $fields;
            }

            return $context;
        }

        return null;
    }

    /**
     * 助手是否在提示用户补充商品 ID（含优化工具报错文案）。
     */
    private function assistantPromptsForMissingProductId(string $message): bool
    {
        return $this->containsAnyPhrase($message, AiIntentGuardConfig::missingIdPrompts());
    }

    /**
     * 从用户消息推断多个优化字段（如“标题和卖点”）。
     *
     * @return list<string>
     */
    private function inferOptimizeFieldsFromMessage(string $message): array
    {
        $fields = [];

        if ($this->containsAnyPhrase($message, ['标题', '名称', '商品名', 'name'])) {
            $fields[] = 'title';
        }

        if ($this->containsAnyPhrase($message, ['描述', '详情', '文案', '内容', '卖点'])) {
            $fields[] = 'description';
        }

        if ($this->containsAnyPhrase($message, ['seo标题', 'meta标题'])) {
            $fields[] = 'seo_title';
        }

        if ($this->containsAnyPhrase($message, ['关键词', 'seo关键词', 'meta关键词'])) {
            $fields[] = 'seo_keywords';
        }

        if ($this->containsAnyPhrase($message, ['seo描述', 'meta描述'])) {
            $fields[] = 'seo_description';
        }

        if ($fields === []) {
            return [$this->inferOptimizeFieldFromMessage($message)];
        }

        return array_values(array_unique($fields));
    }

    /**
     * 从用户消息推断优化字段（默认 title）。
     */
    private function inferOptimizeFieldFromMessage(string $message): string
    {
        if ($this->containsAnyPhrase($message, ['描述', '详情', '文案', '内容', '卖点'])) {
            return 'description';
        }

        if ($this->containsAnyPhrase($message, ['关键词', 'key words', 'seo关键词', 'meta关键词'])) {
            return 'seo_keywords';
        }

        if ($this->containsAnyPhrase($message, ['seo描述', 'meta描述'])) {
            return 'seo_description';
        }

        if ($this->containsAnyPhrase($message, ['seo标题', 'meta标题'])) {
            return 'seo_title';
        }

        return 'title';
    }

    /**
     * 将详情查询字段映射为优化字段。
     */
    private function mapDetailFieldToOptimizeField(string $field): string
    {
        return match (trim($field)) {
            'name'        => 'title',
            'description' => 'description',
            default       => 'title',
        };
    }

    /**
     * 商品分析类批量查询（低库存 / 热销 / 滞销），避免误路由到 product_detail 单字段查询。
     */
    private function resolveProductAnalyticsListMetric(string $normalized): ?string
    {
        if ($this->messageLooksLikeSingleProductScopedQuery($normalized)) {
            return null;
        }

        if ($this->containsAnyPhrase($normalized, [
            '库存不足',
            '库存预警',
            '低库存',
            '库存偏低',
            '缺货',
            '库存低的',
            '库存少的',
            '库存低于',
            '不足的商品',
            '预警商品',
        ])) {
            return 'low_stock';
        }

        if ($this->containsAnyPhrase($normalized, [
            '热销',
            '畅销',
            '卖得最好',
            '销量最高',
            '畅销榜',
            '销售排行',
            '销量排行',
            '卖得好',
        ])) {
            return 'best_sellers';
        }

        if ($this->containsAnyPhrase($normalized, [
            '滞销',
            '卖不动',
            '卖得慢',
            '低销量',
            '不好卖',
        ])) {
            return 'slow_movers';
        }

        return null;
    }

    /**
     * 是否明确指向单个商品（应走 product_detail，而非分析列表）。
     */
    private function messageLooksLikeSingleProductScopedQuery(string $normalized): bool
    {
        if (preg_match('/(?:商品|产品)\s*id\s*[:：=]?\s*\d+/u', $normalized) === 1) {
            return true;
        }

        if (preg_match('/\d+\s*(?:号)?\s*商品/u', $normalized) === 1) {
            return true;
        }

        if (preg_match('/id\s*[:：=]?\s*\d+/u', $normalized) === 1 && $this->containsAnyPhrase($normalized, ['商品', '产品'])) {
            return true;
        }

        return false;
    }

    /**
     * product_detail 缺失 product_id 时是否应阻断并提示用户补充。
     */
    public function shouldBlockDetailQueryForMissingProductId(\Beike\Ai\Services\Intent\IntentResult $intentResult, string $userMessage = ''): bool
    {
        if ($intentResult->toolName !== 'product_detail') {
            return false;
        }

        $parameters = $intentResult->parameters;
        $productId  = (int) ($parameters['product_id'] ?? 0);

        $normalized              = mb_strtolower(trim($userMessage));
        $currentMessageProductId = $this->extractProductIdFromMessage($normalized);
        if ($currentMessageProductId === null && $this->containsAnyPhrase($normalized, AiIntentGuardConfig::vagueProductReferences())) {
            return true;
        }

        return $productId <= 0;
    }

    /**
     * 判断消息是否为订单状态变更指令（含「改为已取消」等跟进短句）。
     */
    public function messageLooksLikeOrderStatusUpdate(string $message, array $history = []): bool
    {
        return $this->resolveOrderStatusUpdateIntent(
            new \Beike\Ai\Services\Intent\IntentResult(
                intent: 'general',
                confidence: 0.0,
                parameters: [],
                reasoning: '',
                toolName: null,
            ),
            mb_strtolower(trim($message)),
            $history
        ) !== null;
    }

    /**
     * 检测是否为需 HITL 的实质性写操作（订单/商品/客户/退款/收藏等）。
     */
    public function detectSubstantiveWriteIntent(string $message, array $history = [], ?string $scene = null): ?\Beike\Ai\Services\Intent\IntentResult
    {
        $guarded = $this->applyToolGuard(
            new \Beike\Ai\Services\Intent\IntentResult(
                intent: 'general',
                confidence: 0.0,
                parameters: [],
                reasoning: '',
                toolName: null,
            ),
            $message,
            $history,
            $scene
        );

        if (! AiToolFlowConfig::isWriteTool($guarded->toolName)) {
            return null;
        }

        return $guarded;
    }

    /**
     * 消息是否表达实质性写操作（用于 HITL pending 时放行业务跟进指令）。
     */
    public function messageLooksLikeSubstantiveWrite(string $message, array $history = [], ?string $scene = null): bool
    {
        return $this->detectSubstantiveWriteIntent($message, $history, $scene) !== null;
    }

    /**
     * 订单状态变更写操作：强制路由 order_status_update，进入 HITL。
     */
    private function resolveOrderStatusUpdateIntent(
        \Beike\Ai\Services\Intent\IntentResult $intentResult,
        string $message,
        array $history = []
    ): ?\Beike\Ai\Services\Intent\IntentResult {
        if (! $this->isOrderStatusUpdateIntent($message, $history)) {
            return null;
        }

        $status = $this->inferOrderTargetStatus($message);
        if ($status === null) {
            return null;
        }

        $params = is_array($intentResult->parameters) ? $intentResult->parameters : [];

        if (! isset($params['status']) || trim((string) $params['status']) === '') {
            $params['status'] = $status;
        }

        $orderNumber = $this->extractOrderNumberFromMessage($message);
        if ($orderNumber !== null) {
            $params['order_number'] = $orderNumber;
        } else {
            $orderId = $this->extractOrderIdFromMessage($message);
            if ($orderId !== null) {
                $params['order_id'] = $orderId;
            }
        }

        if (($params['order_id'] ?? 0) <= 0 && trim((string) ($params['order_number'] ?? '')) === '') {
            $orderContext = $this->inferOrderContextFromRecentHistory($history);
            if ($orderContext !== null) {
                if (isset($orderContext['order_number'])) {
                    $params['order_number'] = $orderContext['order_number'];
                }
                if (isset($orderContext['order_id'])) {
                    $params['order_id'] = $orderContext['order_id'];
                }
            }
        }

        if (($params['order_id'] ?? 0) <= 0 && trim((string) ($params['order_number'] ?? '')) === '') {
            return null;
        }

        return new \Beike\Ai\Services\Intent\IntentResult(
            intent: $intentResult->intent,
            confidence: max((float) $intentResult->confidence, 0.97),
            parameters: $params,
            reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 订单状态变更强制路由 order_status_update'),
            toolName: 'order_status_update',
        );
    }

    private function isOrderStatusUpdateIntent(string $message, array $history = []): bool
    {
        if ($this->containsAnyPhrase($message, ['查询', '查看', '详情', '看看', '列出', '列表'])) {
            return false;
        }

        $mutationPhrases = ['改为', '改成', '设为', '设置为', '更新为', '修改为', '标记为', '变更', '调整', '修改', '更新'];

        if (! $this->containsAnyPhrase($message, $mutationPhrases)) {
            return false;
        }

        if ($this->inferOrderTargetStatus($message) === null) {
            return false;
        }

        if (
            $this->containsAnyPhrase($message, AiIntentGuardConfig::orderKeywords())
            || $this->extractOrderNumberFromMessage($message) !== null
            || $this->extractOrderIdFromMessage($message)     !== null
        ) {
            return true;
        }

        return $this->inferOrderContextFromRecentHistory($history) !== null;
    }

    /**
     * 从最近对话中推断订单号或订单 ID（含助手确认文案「订单 #60」）。
     *
     * @return array{order_id?: int, order_number?: string}|null
     */
    private function inferOrderContextFromRecentHistory(array $history): ?array
    {
        for ($i = count($history) - 1; $i >= 0; $i--) {
            $content = trim((string) ($history[$i]['content'] ?? ''));
            if ($content === '') {
                continue;
            }

            $orderNumber = $this->extractOrderNumberFromMessage($content);
            if ($orderNumber !== null) {
                return ['order_number' => $orderNumber];
            }

            if ($this->messageReferencesOrder($content)) {
                $orderId = $this->extractOrderIdFromMessage($content);
                if ($orderId !== null) {
                    return ['order_id' => $orderId];
                }
            }
        }

        return null;
    }

    private function messageReferencesOrder(string $message): bool
    {
        if ($this->containsAnyPhrase($message, AiIntentGuardConfig::orderKeywords())) {
            return true;
        }

        return preg_match('/订单\s*#?\d+/u', $message) === 1;
    }

    private function inferOrderTargetStatus(string $message): ?string
    {
        $statusPhrases = [
            'paid'       => ['已支付', '支付完成', '标记已支付', '改成已支付', '设为已支付'],
            'shipped'    => ['已发货', '标记已发货', '改成已发货', '设为已发货', '发货'],
            'completed'  => ['已完成', '标记已完成', '改成已完成', '设为已完成', '完成订单'],
            'cancelled'  => ['已取消', '取消订单', '标记已取消', '改成已取消', '设为已取消'],
            'refunding'  => ['退款中', '申请退款', '标记退款', '改成退款'],
        ];

        foreach ($statusPhrases as $status => $phrases) {
            if ($this->containsAnyPhrase($message, $phrases)) {
                return $status;
            }
        }

        if (preg_match('/\bpaid\b/u', $message) === 1) {
            return 'paid';
        }

        if (preg_match('/\bshipped\b/u', $message) === 1) {
            return 'shipped';
        }

        if (preg_match('/\bcompleted\b/u', $message) === 1) {
            return 'completed';
        }

        if (preg_match('/\bcancelled\b/u', $message) === 1) {
            return 'cancelled';
        }

        return null;
    }

    /**
     * 从消息中提取订单号（通常为 11 位及以上数字）。
     */
    private function extractOrderNumberFromMessage(string $message): ?string
    {
        if (preg_match('/订单(?:号|编号)?[^\d]{0,12}(\d{11,})/u', $message, $matches)) {
            return (string) ($matches[1] ?? '');
        }

        if (preg_match('/(?<!\d)(\d{11,})(?!\d)/u', $message, $matches)) {
            return (string) ($matches[1] ?? '');
        }

        return null;
    }

    /**
     * 从消息中提取订单 ID（短数字，且处于订单语境）。
     */
    private function extractOrderIdFromMessage(string $message): ?int
    {
        if (preg_match('/订单[^\d]{0,12}(?:id|编号)?[=:#\s]*(\d{1,10})(?!\d)/iu', $message, $matches)) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 ? $id : null;
        }

        if (preg_match('/(?<!\d)(\d{1,10})(?!\d)/u', $message, $matches)) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 && $id < 10000000000 ? $id : null;
        }

        return null;
    }

    /**
     * 客户信息写操作跟进（更新/删除），可从历史继承 customer_id。
     */
    private function resolveCustomerWriteFollowUpIntent(
        \Beike\Ai\Services\Intent\IntentResult $intentResult,
        string $message,
        array $history = [],
        ?string $scene = null
    ): ?\Beike\Ai\Services\Intent\IntentResult {
        if ($this->containsAnyPhrase($message, ['查询', '查看', '详情', '看看', '列出', '列表', '分析', '洞察'])) {
            return null;
        }

        $writeKeywords = AiIntentGuardConfig::writeIntentKeywords();

        if ($this->isCustomerDeleteIntent($message)) {
            $customerId = $this->resolveCustomerIdForMutation($message, $history);
            if ($customerId === null) {
                return null;
            }

            $params                = is_array($intentResult->parameters) ? $intentResult->parameters : [];
            $params['customer_id'] = $customerId;

            return new \Beike\Ai\Services\Intent\IntentResult(
                intent: $intentResult->intent,
                confidence: max((float) $intentResult->confidence, 0.97),
                parameters: $params,
                reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 删除客户意图强制路由 customer_delete'),
                toolName: 'customer_delete',
            );
        }

        if (! $this->isCustomerUpdateIntent($message, $history)) {
            return null;
        }

        $customerId = $this->resolveCustomerIdForMutation($message, $history);
        if ($customerId === null) {
            return null;
        }

        $params                = is_array($intentResult->parameters) ? $intentResult->parameters : [];
        $params['customer_id'] = $customerId;
        $params                = $this->mergeCustomerUpdateParameters($message, $params);

        if (! $this->hasCustomerUpdateFields($params)) {
            return null;
        }

        return new \Beike\Ai\Services\Intent\IntentResult(
            intent: $intentResult->intent,
            confidence: max((float) $intentResult->confidence, 0.97),
            parameters: $params,
            reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 更新客户意图强制路由 customer_update'),
            toolName: 'customer_update',
        );
    }

    /**
     * 退款/售后写操作跟进。
     */
    private function resolveRefundWriteFollowUpIntent(
        \Beike\Ai\Services\Intent\IntentResult $intentResult,
        string $message,
        array $history = []
    ): ?\Beike\Ai\Services\Intent\IntentResult {
        if (! $this->isRefundProcessIntent($message, $history)) {
            return null;
        }

        $params  = is_array($intentResult->parameters) ? $intentResult->parameters : [];
        $orderId = $this->extractOrderIdFromMessage($message);
        if ($orderId === null) {
            $orderContext = $this->inferOrderContextFromRecentHistory($history);
            $orderId      = (int) ($orderContext['order_id'] ?? 0);
        }

        if ($orderId <= 0) {
            return null;
        }

        $params['order_id'] = $orderId;
        if (! isset($params['type']) || trim((string) $params['type']) === '') {
            $params['type'] = $this->inferRefundType($message);
        }

        return new \Beike\Ai\Services\Intent\IntentResult(
            intent: $intentResult->intent,
            confidence: max((float) $intentResult->confidence, 0.97),
            parameters: $params,
            reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 退款/售后意图强制路由 refund_process'),
            toolName: 'refund_process',
        );
    }

    /**
     * 客户收藏写操作跟进（添加/移除）。
     */
    private function resolveCustomerWishlistWriteFollowUpIntent(
        \Beike\Ai\Services\Intent\IntentResult $intentResult,
        string $message,
        array $history = []
    ): ?\Beike\Ai\Services\Intent\IntentResult {
        if (! $this->isCustomerWishlistMutationIntent($message, $history)) {
            return null;
        }

        $params     = is_array($intentResult->parameters) ? $intentResult->parameters : [];
        $customerId = $this->resolveCustomerIdForMutation($message, $history);
        $productId  = $this->resolveProductIdForMutation($message, $history);

        if ($customerId === null || $productId === null) {
            return null;
        }

        $params['customer_id'] = $customerId;
        $params['product_id']  = $productId;
        $params['action']      = $this->inferWishlistAction($message);

        return new \Beike\Ai\Services\Intent\IntentResult(
            intent: $intentResult->intent,
            confidence: max((float) $intentResult->confidence, 0.97),
            parameters: $params,
            reasoning: trim(($intentResult->reasoning ?: '') . ' | guard: 客户收藏变更强制路由 customer_wishlist'),
            toolName: 'customer_wishlist',
        );
    }

    private function isCustomerDeleteIntent(string $message): bool
    {
        $keywords = AiIntentGuardConfig::writeIntentKeywords();

        return $this->containsAnyPhrase($message, (array) ($keywords['delete'] ?? []))
            && $this->containsAnyPhrase($message, AiIntentGuardConfig::customerKeywords());
    }

    private function isCustomerUpdateIntent(string $message, array $history = []): bool
    {
        $mutationPhrases = ['改为', '改成', '设为', '设置为', '更新为', '修改为', '标记为', '调整', '修改', '更新'];
        $writeKeywords   = AiIntentGuardConfig::writeIntentKeywords();

        if (
            ! $this->containsAnyPhrase($message, $mutationPhrases)
            && ! $this->containsAnyPhrase($message, (array) ($writeKeywords['update'] ?? []))
        ) {
            return false;
        }

        if (
            $this->containsAnyPhrase($message, AiIntentGuardConfig::customerKeywords())
            || $this->extractCustomerIdFromMessage($message) !== null
        ) {
            return true;
        }

        return $this->inferCustomerContextFromRecentHistory($history) !== null;
    }

    private function isRefundProcessIntent(string $message, array $history = []): bool
    {
        if ($this->containsAnyPhrase($message, ['查询', '查看', '详情', '看看', '列出', '列表'])) {
            return false;
        }

        $refundPhrases = ['退款', '退货', '售后', 'rma', '退单'];
        $actionPhrases = ['申请', '处理', '发起', '创建', '提交', '办理', '改为', '改成', '设为'];

        if (! $this->containsAnyPhrase($message, $refundPhrases)) {
            return false;
        }

        if ($this->containsAnyPhrase($message, $actionPhrases)) {
            return true;
        }

        return $this->inferOrderContextFromRecentHistory($history) !== null;
    }

    private function isCustomerWishlistMutationIntent(string $message, array $history = []): bool
    {
        if (! $this->containsAnyPhrase($message, ['收藏', '心愿单', 'wishlist', '愿望清单'])) {
            return false;
        }

        if ($this->containsAnyPhrase($message, ['添加', '加入', '移除', '删除', '取消收藏', '去掉'])) {
            return true;
        }

        return $this->inferCustomerContextFromRecentHistory($history) !== null
            && $this->inferProductIdFromRecentHistory($history)       !== null;
    }

    private function inferRefundType(string $message): string
    {
        if ($this->containsAnyPhrase($message, ['退货', 'return'])) {
            return 'return';
        }

        return 'refund';
    }

    private function inferWishlistAction(string $message): string
    {
        if ($this->containsAnyPhrase($message, ['移除', '删除', '取消收藏', '去掉', 'remove'])) {
            return 'remove';
        }

        return 'add';
    }

    private function resolveCustomerIdForMutation(string $message, array $history): ?int
    {
        $labeled = $this->extractLabeledCustomerIdFromMessage($message);
        if ($labeled !== null) {
            return $labeled;
        }

        $fromMessage = $this->extractCustomerIdFromMessage($message);
        if ($fromMessage !== null) {
            return $fromMessage;
        }

        $context = $this->inferCustomerContextFromRecentHistory($history);

        return isset($context['customer_id']) ? (int) $context['customer_id'] : null;
    }

    private function resolveProductIdForMutation(string $message, array $history): ?int
    {
        $labeled = $this->extractLabeledProductIdFromMessage($message);
        if ($labeled !== null) {
            return $labeled;
        }

        if ($this->messageHasProductFieldValueOnly($message)) {
            return $this->inferProductIdFromRecentHistory($history);
        }

        $fromMessage = $this->extractProductIdFromMessage($message);
        if ($fromMessage !== null && $this->messageReferencesProduct($message)) {
            return $fromMessage;
        }

        return $this->inferProductIdFromRecentHistory($history);
    }

    /**
     * @return array{customer_id?: int}|null
     */
    private function inferCustomerContextFromRecentHistory(array $history): ?array
    {
        for ($i = count($history) - 1; $i >= 0; $i--) {
            $content = trim((string) ($history[$i]['content'] ?? ''));
            if ($content === '') {
                continue;
            }

            $customerId = $this->extractLabeledCustomerIdFromMessage($content)
                ?? $this->extractCustomerIdFromMessage($content);
            if ($customerId !== null) {
                return ['customer_id' => $customerId];
            }

            if ($this->messageReferencesCustomer($content)) {
                $customerId = $this->extractCustomerIdFromMessage($content);
                if ($customerId !== null) {
                    return ['customer_id' => $customerId];
                }
            }
        }

        return null;
    }

    private function extractLabeledCustomerIdFromMessage(string $message): ?int
    {
        if (preg_match('/客户\s*#?\s*(\d{1,10})(?!\d)/u', $message, $matches) === 1) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 ? $id : null;
        }

        if (preg_match('/customer[_\s-]*id\s*[=:#]?\s*(\d{1,10})(?!\d)/iu', $message, $matches) === 1) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 ? $id : null;
        }

        return null;
    }

    private function extractCustomerIdFromMessage(string $message): ?int
    {
        if (preg_match('/客户[^\d]{0,12}(?:id|编号)?[=:#\s]*(\d{1,10})(?!\d)/iu', $message, $matches)) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 ? $id : null;
        }

        if ($this->messageReferencesCustomer($message) && preg_match('/(?<!\d)(\d{1,10})(?!\d)/u', $message, $matches)) {
            $id = (int) ($matches[1] ?? 0);

            return $id > 0 ? $id : null;
        }

        return null;
    }

    private function messageReferencesCustomer(string $message): bool
    {
        if ($this->containsAnyPhrase(mb_strtolower($message), AiIntentGuardConfig::customerKeywords())) {
            return true;
        }

        return preg_match('/客户\s*#?\d+/u', $message) === 1;
    }

    private function mergeCustomerUpdateParameters(string $message, array $params): array
    {
        if ($this->containsAnyPhrase($message, ['禁用', '停用', '冻结'])) {
            $params['active'] = false;
        } elseif ($this->containsAnyPhrase($message, ['启用', '激活', '解冻'])) {
            $params['active'] = true;
        }

        if ($this->containsAnyPhrase($message, ['审核通过', '通过审核', 'approved'])) {
            $params['status'] = 'approved';
        } elseif ($this->containsAnyPhrase($message, ['拒绝', '驳回', 'rejected'])) {
            $params['status'] = 'rejected';
        } elseif ($this->containsAnyPhrase($message, ['待审核', 'pending'])) {
            $params['status'] = 'pending';
        }

        if (preg_match('/邮箱(?:改为|改成|设为|设置为|更新为|修改为)?[：:\s]*([^\s，,；;]+)/u', $message, $matches) === 1) {
            $email = trim((string) ($matches[1] ?? ''));
            if ($email !== '') {
                $params['email'] = $email;
            }
        }

        if (preg_match('/(?:名称|姓名)(?:改为|改成|设为|设置为|更新为|修改为)?[：:\s]*(.+)$/u', $message, $matches) === 1) {
            $name = trim((string) ($matches[1] ?? ''));
            if ($name !== '') {
                $params['name'] = $name;
            }
        }

        return $params;
    }

    private function hasCustomerUpdateFields(array $params): bool
    {
        foreach (['name', 'email', 'password', 'customer_group_id', 'status', 'active'] as $field) {
            if (array_key_exists($field, $params)) {
                return true;
            }
        }

        return false;
    }
}
