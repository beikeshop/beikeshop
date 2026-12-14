<?php

namespace Beike\Ai\Services\Router;

class OutputFormatter
{
    /**
     * 输出格式类型
     */
    public const FORMAT_JSON = 'json';

    public const FORMAT_HTML = 'html';

    public const FORMAT_TEXT = 'text';

    /**
     * 格式化输出
     */
    public function format(mixed $result, array $context = []): array
    {
        $intent = $context['intent'] ?? 'general';
        $format = $this->determineFormat($intent, $context);

        // 如果 result 是 toolResponse 返回的 JSON 字符串，解析它
        $parsedResult           = $this->parseToolResponse($result);
        $rawData                = $parsedResult['data'] ?? $result;
        $shouldBypassFormatting = $this->shouldBypassFormatting($parsedResult, $rawData);

        return [
            'success' => $parsedResult['success'] ?? true,
            'format'  => $format,
            'data'    => $shouldBypassFormatting
                ? $rawData
                : $this->applyFormat($rawData, $format),
            'message' => $parsedResult['message'] ?? '',
            'meta'    => array_merge(
                $parsedResult['meta'] ?? [],
                [
                    'intent' => $intent,
                    'tool'   => $context['tool'] ?? null,
                ]
            ),
        ];
    }

    /**
     * 确认/失败等控制流响应必须保留原始结构，不能被文本/HTML格式化破坏。
     */
    protected function shouldBypassFormatting(array $parsedResult, mixed $data): bool
    {
        if (($parsedResult['success'] ?? true) === false) {
            return true;
        }

        if (! is_array($data)) {
            return false;
        }

        if (($data['confirmation_required'] ?? false) === true) {
            return true;
        }

        if (isset($data['form_helper']) && is_array($data['form_helper'])) {
            return true;
        }

        if (isset($data['selection_helper']) && is_array($data['selection_helper'])) {
            return true;
        }

        $metaType = strtolower((string) ($parsedResult['meta']['type'] ?? ''));
        if ($metaType === 'confirmation') {
            return true;
        }

        // table/card/list 需保留结构化 data 供前端 MessageRenderer 渲染，不能压成纯文本
        if (in_array($metaType, ['table', 'card', 'list'], true)) {
            return true;
        }

        if ($this->isStructuredPayload($data)) {
            return true;
        }

        return false;
    }

    /**
     * 判断是否为应保留结构的业务数据（非纯 message/text 文案）。
     */
    protected function isStructuredPayload(array $data): bool
    {
        if ($data === []) {
            return false;
        }

        if ($this->isListArray($data)) {
            return false;
        }

        $keys = array_keys($data);
        if (count($keys) === 1 && in_array($keys[0], ['message', 'text'], true)) {
            return false;
        }

        if (isset($data['items']) && is_array($data['items'])) {
            return true;
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                return true;
            }
        }

        return count($keys) > 1;
    }

    protected function isListArray(array $data): bool
    {
        if ($data === []) {
            return false;
        }

        return array_keys($data) === range(0, count($data) - 1);
    }

    /**
     * 解析 toolResponse 返回的 JSON 字符串
     */
    protected function parseToolResponse(mixed $result): array
    {
        if (! is_string($result)) {
            return is_array($result) ? $result : ['data' => $result];
        }

        $trimmed = trim($result);
        if (! str_starts_with($trimmed, '{') && ! str_starts_with($trimmed, '[')) {
            return ['data' => $result];
        }

        try {
            $parsed = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($parsed)) {
                return ['data' => $result];
            }

            // 检查是否是 toolResponse 格式 {success, code, message, data, meta}
            if (isset($parsed['success']) && isset($parsed['meta'])) {
                return $parsed;
            }

            return ['data' => $parsed];
        } catch (\JsonException $e) {
            return ['data' => $result];
        }
    }

    /**
     * 确定输出格式
     */
    protected function determineFormat(string $intent, array $context): string
    {
        // 优先按工具名称预设格式
        $toolFormatMap = [
            'product_list'         => self::FORMAT_HTML,
            'product_analytics'    => self::FORMAT_HTML,
            'product_detail'       => self::FORMAT_JSON,
            'product_optimization' => self::FORMAT_JSON,
            'order_analytics'      => self::FORMAT_HTML,
            'order_query'          => self::FORMAT_JSON,
            'order_trend'          => self::FORMAT_HTML,
            'product_create'       => self::FORMAT_JSON,
            'product_update'       => self::FORMAT_JSON,
            'product_delete'       => self::FORMAT_TEXT,
            'customer_query'       => self::FORMAT_JSON,
        ];

        $tool = $context['tool'] ?? '';
        if ($tool && isset($toolFormatMap[$tool])) {
            return $toolFormatMap[$tool];
        }

        // 回退到 intent 模式匹配
        if (str_starts_with($intent, 'query_')) {
            return self::FORMAT_JSON;
        }

        if (str_contains($intent, 'analytics')) {
            return self::FORMAT_HTML;
        }

        return self::FORMAT_TEXT;
    }

    /**
     * 应用格式
     */
    protected function applyFormat(mixed $result, string $format): mixed
    {
        if ($format === self::FORMAT_HTML && is_array($result)) {
            return $this->toHtmlCards($result);
        }

        if ($format === self::FORMAT_TEXT && is_array($result)) {
            return $this->toTextList($result);
        }

        return $result;
    }

    /**
     * 转换为 HTML 卡片
     */
    protected function toHtmlCards(array $data): string
    {
        if (empty($data)) {
            return '<div class="ai-empty">暂无数据</div>';
        }

        $html = '<div class="ai-cards">';
        foreach ($data as $item) {
            $html .= '<div class="ai-card">';
            foreach ($item as $key => $value) {
                if (is_array($value)) {
                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                }
                $label = $this->translateKey($key);
                $html .= sprintf(
                    '<div class="ai-card-item"><span class="ai-card-label">%s:</span> %s</div>',
                    htmlspecialchars($label),
                    htmlspecialchars((string) $value)
                );
            }
            $html .= '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * 转换为文本列表
     */
    protected function toTextList(array $data): string
    {
        if (empty($data)) {
            return '暂无数据';
        }

        $lines = [];
        foreach ($data as $item) {
            if (is_array($item)) {
                $lines[] = implode(' | ', array_map(
                    fn ($value) => $this->stringifyTextValue($value),
                    $item
                ));
            } else {
                $lines[] = $this->stringifyTextValue($item);
            }
        }

        return implode("\n", $lines);
    }

    protected function stringifyTextValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '是' : '否';
        }

        if ($value === null) {
            return '';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return is_string($encoded) ? $encoded : '[复杂数据]';
    }

    /**
     * 翻译键名
     */
    protected function translateKey(string $key): string
    {
        $translations = [
            'id'         => 'ID',
            'name'       => '名称',
            'price'      => '价格',
            'quantity'   => '库存',
            'status'     => '状态',
            'created_at' => '创建时间',
            'updated_at' => '更新时间',
        ];

        return $translations[$key] ?? $key;
    }
}
