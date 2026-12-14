<?php

namespace Beike\Ai\Services\Tool\Tools\Product;

use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Ai\Support\ProductCardPresenter;
use Beike\Repositories\ProductRepo;
use Laravel\Ai\Tools\Request;

class ProductDetailTool extends BaseTool
{
    /**
     * 工具描述
     */
    public function description(): string
    {
        return '查询单个商品的详细信息';
    }

    /**
     * 参数 Schema
     */
    public function schema($schema): array
    {
        return array_merge(
            $this->productIdSchema($schema),
            [
                'fields' => $schema->string()
                    ->description('可选，逗号分隔的返回字段。可用字段：id=商品ID, name=标题/名称, description=描述, price=价格, quantity=库存, active=状态, sku=货号, images=图片, brand=品牌, category=分类, spec_type=规格类型(single/multi), spec_type_label=规格类型文案。留空返回全部字段')
                    ->default(''),
            ]
        );
    }

    /**
     * 处理逻辑
     */
    protected function doHandle(array $input): mixed
    {
        $request   = new Request($input);
        $productId = $request->integer('product_id');
        $fieldsStr = $request->string('fields', '');

        if (! $productId || $productId <= 0) {
            return $this->toolResponse(false, null, '请提供商品ID，例如：58商品详情', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        try {
            $product = ProductRepo::getProductDetail($productId);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->toolResponse(false, null, '商品不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $productData = $this->formatProductForCard($product);

        $requestedFields = [];
        $responseData    = $productData;
        if ($fieldsStr !== '') {
            $requestedFields = array_map('trim', explode(',', $fieldsStr));
            $allowedFields   = ['id', 'name', 'description', 'price', 'quantity', 'active', 'sku', 'images', 'main_image', 'thumbnail', 'brand', 'category', 'spec_type', 'spec_type_label'];
            $requestedFields = array_values(array_intersect($requestedFields, $allowedFields));
            if ($requestedFields !== []) {
                $responseData = array_intersect_key($productData, array_flip($requestedFields));
            }
        }

        $response = ['data' => $responseData];
        if ($requestedFields !== []) {
            $response['html'] = $this->renderFieldOnlyHtml($productData, $requestedFields);
        } else {
            $response['html'] = view('ai::admin.ai-chat.components.product-card', [
                'product' => $productData,
            ])->render();
        }

        return $this->toolResponse(true, $response, '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_CARD, [
            'render_binding' => 'product-card',
        ]);
    }

    private function renderFieldOnlyHtml(array $data, array $fields): string
    {
        $fieldLabels = [
            'id'              => '商品ID',
            'name'            => '标题',
            'description'     => '描述',
            'price'           => '价格',
            'quantity'        => '库存',
            'active'          => '状态',
            'sku'             => '货号',
            'images'          => '图片',
            'main_image'      => '主图',
            'thumbnail'       => '缩略图',
            'brand'           => '品牌',
            'category'        => '分类',
            'spec_type'       => '规格类型',
            'spec_type_label' => '规格类型',
        ];

        $isSingleField = count($fields) === 1;

        if ($isSingleField) {
            $field = $fields[0];
            $value = $data[$field] ?? '';

            if ($field === 'description') {
                if (! is_string($value) || trim($value) === '' || $value === '（无详细描述）') {
                    return ProductCardPresenter::renderDescriptionFieldHtml('', (int) ($data['id'] ?? 0));
                }

                return ProductCardPresenter::renderDescriptionFieldHtml($value, (int) ($data['id'] ?? 0));
            }

            $label = $fieldLabels[$field] ?? $field;

            $html = '<div class="ai-product-field ai-product-field--' . htmlspecialchars($field, ENT_QUOTES, 'UTF-8') . '">';
            $html .= '<div class="ai-product-field__label">';
            $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/></svg>';
            $html .= '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
            $html .= '</div>';
            $html .= '<div class="ai-product-field__body">';
            $html .= $this->formatFieldHtmlValue($value, $field, true);
            $html .= '</div>';
            $html .= '</div>';

            return $html;
        }

        // Multiple fields: use card wrapper
        $html = '<div class="ai-product-card" style="width:100%;border-radius:16px;background:#ffffff;box-shadow:0 1px 3px rgba(0,0,0,0.06),0 4px 12px rgba(0,0,0,0.04);overflow:hidden;border:1px solid #f0f0f0">';
        $html .= '<div style="padding:16px">';

        foreach ($fields as $field) {
            $label = $fieldLabels[$field] ?? $field;
            $value = $data[$field]        ?? '';

            if ($field === 'description') {
                if (! is_string($value) || trim($value) === '' || $value === '（无详细描述）') {
                    continue;
                }
                $html .= ProductCardPresenter::renderDescriptionFieldHtml($value, (int) ($data['id'] ?? 0));

                continue;
            }

            $html .= '<div class="ai-field-row" style="margin-bottom:12px">';
            $html .= '<div style="font-size:12px;font-weight:600;color:#64748b;margin-bottom:6px;display:flex;align-items:center;gap:6px">';
            $html .= '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" style="opacity:0.6;flex-shrink:0"><path d="M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2z"/></svg>';
            $html .= htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
            $html .= '</div>';
            $html .= '<div class="ai-field-value" style="font-size:14px;line-height:1.65;color:#1e293b;white-space:pre-wrap;word-break:break-word">';
            $html .= $this->formatFieldHtmlValue($value, $field);
            $html .= '</div>';
            $html .= '</div>';
        }

        return $html . '</div></div>';
    }

    private function formatFieldHtmlValue(mixed $value, string $field, bool $isSingleField = false): string
    {
        if ($field === 'description' && is_string($value)) {
            return '';
        }

        if ($field === 'active') {
            $statusBg    = $value ? 'rgba(34,197,94,0.1)' : 'rgba(148,163,184,0.15)';
            $statusColor = $value ? '#16a34a' : '#64748b';
            $statusText  = $value ? '上架' : '下架';

            return '<span style="display:inline-flex;align-items:center;height:22px;padding:0 10px;border-radius:999px;font-size:12px;font-weight:600;background:' . $statusBg . ';color:' . $statusColor . '">' . $statusText . '</span>';
        }

        if (is_array($value)) {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return '<code style="background:#f1f5f9;border-radius:6px;padding:2px 8px;font-size:12px;color:#475569">' . htmlspecialchars(is_string($encoded) ? $encoded : '[复杂数据]', ENT_QUOTES, 'UTF-8') . '</code>';
        }

        // For single field title queries, show larger text
        if ($isSingleField && $field === 'name') {
            return '<div style="font-size:15px;font-weight:600;color:#1e293b;line-height:1.5">' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</div>';
        }

        return '<span style="font-size:14px;color:#1e293b">' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    private function formatProductForCard(mixed $product): array
    {
        return $this->redact(ProductCardPresenter::format($product));
    }
}
