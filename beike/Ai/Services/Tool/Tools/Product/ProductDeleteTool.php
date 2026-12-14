<?php

namespace Beike\Ai\Services\Tool\Tools\Product;

use Beike\Admin\Services\Contracts\ProductServiceInterface;
use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Models\Product;
use Laravel\Ai\Tools\Request;

class ProductDeleteTool extends BaseTool
{
    /**
     * 构造函数
     */
    public function __construct(
        private ProductServiceInterface $productService
    ) {}

    /**
     * 工具描述
     */
    public function description(): string
    {
        return '删除商品（软删除）';
    }

    /**
     * 参数 Schema
     */
    public function schema($schema): array
    {
        return $this->productIdSchema($schema);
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
     * 处理逻辑
     */
    protected function doHandle(array $input): mixed
    {
        $request   = new Request($input);
        $productId = $request->integer('product_id');
        $product   = Product::query()->find($productId);

        if (! $product) {
            return $this->toolResponse(false, null, '商品不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return $this->toolResponse(true, [
            'id'      => $product->id,
            'deleted' => $this->productService->delete($product),
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    protected function requiresConfirmation(array $input): bool
    {
        $productId = (int) ($input['product_id'] ?? 0);

        return $productId > 0 && Product::query()->whereKey($productId)->exists();
    }

    protected function confirmationExtraItems(array $input): array
    {
        $productId = (int) ($input['product_id'] ?? 0);
        if ($productId <= 0) {
            return [];
        }

        $product = Product::query()
            ->select(['id'])
            ->with(['description:id,product_id,name'])
            ->find($productId);

        if (! $product) {
            return [[
                'label' => '目标商品',
                'value' => "#{$productId}",
            ]];
        }

        $name  = trim((string) ($product->description?->name ?? ''));
        $value = $name !== '' ? "#{$product->id} {$name}" : "#{$product->id}";

        return [[
            'label' => '目标商品',
            'value' => $value,
        ]];
    }
}
