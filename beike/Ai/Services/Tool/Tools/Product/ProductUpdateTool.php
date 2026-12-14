<?php

namespace Beike\Ai\Services\Tool\Tools\Product;

use Beike\Admin\Services\Contracts\ProductServiceInterface;
use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Ai\Support\CatalogImagePath;
use Beike\Models\Product;
use Laravel\Ai\Tools\Request;

class ProductUpdateTool extends BaseTool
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
        return '更新已存在商品的信息，支持商品名称、描述、SEO 标题、SEO 关键词、SEO 描述、价格、库存、图片和上架状态。仅当用户明确要求修改已有商品，并明确提供商品 ID 时使用；遇到创建/新增商品请求绝不能使用。';
    }

    /**
     * 参数 Schema
     */
    public function schema($schema): array
    {
        return array_merge(
            $this->productIdSchema($schema, '要更新的现有商品 ID，必须来自用户明确提供，不能猜测'),
            [
                'name' => $schema
                    ->string()
                    ->description('商品名称'),
                'description' => $schema
                    ->string()
                    ->description('商品描述'),
                'meta_title' => $schema
                    ->string()
                    ->description('SEO 标题'),
                'meta_keywords' => $schema
                    ->string()
                    ->description('SEO 关键词'),
                'meta_description' => $schema
                    ->string()
                    ->description('SEO 描述'),
                'price' => $schema
                    ->number()
                    ->description('商品价格'),
                'quantity' => $schema
                    ->integer()
                    ->description('库存数量'),
                'active' => $schema
                    ->boolean()
                    ->description('商品上架状态：true=在售，false=下架；仅当用户明确要求上架或下架时填写'),
                'images' => $schema->array()->items($schema->string())
                    ->description('完整替换商品图片列表，使用 product_image_upload 返回的 path，第一张为主图。省略时保留原图，空数组清空图片'),
            ]
        );
    }

    protected function preConfirmationValidation(array $input): ?string
    {
        if ($this->shouldRejectCreateIntent($input)) {
            return null;
        }

        $productId = (int) ($input['product_id'] ?? 0);
        if ($productId <= 0) {
            return $this->toolResponse(false, null, '商品ID不能为空', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        if (! Product::query()->whereKey($productId)->exists()) {
            return $this->toolResponse(false, null, '商品不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        if ($this->resolveChangedFieldLabels($input) === []) {
            return $this->toolResponse(false, null, '没有要更新的字段', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        if (array_key_exists('name', $input) && trim((string) $input['name']) === '') {
            return $this->toolResponse(false, null, '商品名称不能为空', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        return null;
    }

    /**
     * 处理逻辑
     */
    protected function doHandle(array $input): mixed
    {
        if ($this->shouldRejectCreateIntent($input)) {
            return $this->toolResponse(false, null, '检测到当前请求是在创建商品，而不是更新已有商品。请改用创建商品流程，或明确提供要更新的商品 ID 和字段。', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $request   = new Request($input);
        $productId = $request->integer('product_id');
        $product   = Product::query()->with(['descriptions', 'masterSku', 'skus'])->find($productId);

        if (! $product) {
            return $this->toolResponse(false, null, '商品不存在', ToolResponseCode::BUSINESS_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $name        = trim((string) $request->string('name', ''));
        $description = (string) $request->string('description', '');
        $data        = validator($input, [
            'images'   => ['sometimes', 'array', 'list'],
            'images.*' => ['bail', 'required', 'string', new CatalogImagePath],
        ])->validate();
        $fields      = [];

        if ($request->has('name')) {
            if ($name === '') {
                return $this->toolResponse(false, null, '商品名称不能为空', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
            }

            $fields['name'] = $name;
        }

        if ($request->has('description')) {
            $fields['description'] = $description;
        }

        if ($request->has('meta_title')) {
            $fields['meta_title'] = (string) $request->string('meta_title', '');
        }

        if ($request->has('meta_keywords')) {
            $fields['meta_keywords'] = (string) $request->string('meta_keywords', '');
        }

        if ($request->has('meta_description')) {
            $fields['meta_description'] = (string) $request->string('meta_description', '');
        }

        if ($request->has('price')) {
            $fields['price'] = (float) $input['price'];
        }

        if ($request->has('quantity')) {
            $fields['quantity'] = $request->integer('quantity');
        }

        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }

        if ($data === [] && $fields === []) {
            return $this->toolResponse(false, null, '没有要更新的字段', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        if ($data !== []) {
            $product->update($data);
        }

        if (array_intersect_key($fields, [
            'name'             => true,
            'description'      => true,
            'meta_title'       => true,
            'meta_keywords'    => true,
            'meta_description' => true,
        ]) !== []) {
            $this->syncDescriptions($product, $fields);
        }

        if (array_intersect_key($fields, ['price' => true, 'quantity' => true]) !== []) {
            $this->syncDefaultSku($product, $fields);
        }

        return $this->toolResponse(true, ['id' => $product->id], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    protected function requiresConfirmation(array $input): bool
    {
        if ($this->shouldRejectCreateIntent($input)) {
            return false;
        }

        $productId = (int) ($input['product_id'] ?? 0);
        if ($productId <= 0 || ! Product::query()->whereKey($productId)->exists()) {
            return false;
        }

        return $this->resolveChangedFieldLabels($input) !== [];
    }

    protected function buildConfirmationMessage(array $input): string
    {
        $productId = (int) ($input['product_id'] ?? 0);
        $changes   = $this->resolveChangedFieldLabels($input);
        $fields    = $changes !== [] ? implode('、', $changes) : '基础信息';

        return "将更新商品 #{$productId}，修改字段：{$fields}。请回复“确认”继续，或回复“取消”终止。";
    }

    protected function confirmationTarget(array $input): array
    {
        return [
            'product_id' => (int) ($input['product_id'] ?? 0),
            'fields'     => $this->resolveChangedFieldLabels($input),
        ];
    }

    protected function syncDescriptions(Product $product, array $fields): void
    {
        $descriptions = $product->descriptions
            ->keyBy(fn ($description): string => $this->normalizeLocale((string) $description->locale));

        $fallbackName    = (string) ($descriptions->first()?->name ?? '');
        $fallbackContent = (string) ($descriptions->first()?->content ?? '');

        foreach ($this->resolveTargetLocales($product) as $locale) {
            $existing = $descriptions->get($locale);

            $product->descriptions()->updateOrCreate(
                ['locale' => $locale],
                [
                    'name'             => array_key_exists('name', $fields) ? $fields['name'] : (string) ($existing?->name ?? $fallbackName),
                    'content'          => array_key_exists('description', $fields) ? $fields['description'] : (string) ($existing?->content ?? $fallbackContent),
                    'meta_title'       => array_key_exists('meta_title', $fields) ? $fields['meta_title'] : (string) ($existing?->meta_title ?? ''),
                    'meta_description' => array_key_exists('meta_description', $fields) ? $fields['meta_description'] : (string) ($existing?->meta_description ?? ''),
                    'meta_keywords'    => array_key_exists('meta_keywords', $fields) ? $fields['meta_keywords'] : (string) ($existing?->meta_keywords ?? ''),
                ]
            );
        }
    }

    protected function syncDefaultSku(Product $product, array $fields): void
    {
        $sku = $product->masterSku ?: $product->skus->first();

        if (! $sku) {
            throw new \RuntimeException('商品缺少默认 SKU，无法更新价格或库存');
        }

        $updates = [];

        if (array_key_exists('price', $fields)) {
            $updates['price']        = $fields['price'];
            $updates['origin_price'] = $fields['price'];
        }

        if (array_key_exists('quantity', $fields)) {
            $updates['quantity'] = (int) $fields['quantity'];
        }

        if ($updates !== []) {
            $sku->update($updates);
        }
    }

    protected function resolveTargetLocales(Product $product): array
    {
        $available = collect(locales())
            ->pluck('code')
            ->map(fn (mixed $code): string => $this->normalizeLocale((string) $code))
            ->filter()
            ->all();

        $existing = $product->descriptions
            ->pluck('locale')
            ->map(fn (mixed $locale): string => $this->normalizeLocale((string) $locale))
            ->filter()
            ->all();

        $locales = array_values(array_unique(array_merge($available, $existing)));

        return $locales !== [] ? $locales : [$this->normalizeLocale((string) locale()) ?: 'en'];
    }

    protected function resolveChangedFieldLabels(array $input): array
    {
        $labels = [];

        foreach ([
            'name'             => '名称',
            'description'      => '描述',
            'meta_title'       => 'SEO 标题',
            'meta_keywords'    => 'SEO 关键词',
            'meta_description' => 'SEO 描述',
            'price'            => '价格',
            'quantity'         => '库存',
            'active'           => '上下架状态',
            'images'           => '商品图片',
        ] as $field => $label) {
            if (array_key_exists($field, $input)) {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    protected function confirmationExtraItems(array $input): array
    {
        $fields = $this->resolveChangedFieldLabels($input);

        if ($fields === []) {
            return [];
        }

        return [[
            'label' => '修改字段',
            'value' => implode('、', $fields),
        ]];
    }

    protected function normalizeLocale(string $locale): string
    {
        return str_replace('-', '_', strtolower(trim($locale)));
    }

    protected function shouldRejectCreateIntent(array $input): bool
    {
        if ($this->resolveChangedFieldLabels($input) === []) {
            return false;
        }

        $message = mb_strtolower(trim((string) $this->getToolExecutionContext()->get('user_message', '')));
        if ($message === '') {
            return false;
        }

        $hasCreateIntent = $this->containsAnyKeyword($message, [
            '创建商品',
            '创建一个商品',
            '创建一商品',
            '新建商品',
            '新增商品',
            '添加商品',
            '创建',
            '新建',
            '新增',
        ]);

        if (! $hasCreateIntent) {
            return false;
        }

        $hasUpdateIntent = $this->containsAnyKeyword($message, [
            '更新',
            '修改',
            '上架',
            '下架',
            '停售',
            '启用',
            '禁用',
            '在售',
        ]);

        return ! $hasUpdateIntent;
    }

    protected function containsAnyKeyword(string $message, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (mb_strpos($message, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }
}
