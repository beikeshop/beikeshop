<?php

namespace Beike\Ai\Services\Tool\Tools\Product;

use Beike\Admin\Services\Contracts\ProductServiceInterface;
use Beike\Ai\Services\Rendering\TypeInferenceRules;
use Beike\Ai\Services\Tool\ToolResponseCode;
use Beike\Ai\Services\Tool\Tools\BaseTool;
use Beike\Ai\Support\CatalogImagePath;
use Laravel\Ai\Tools\Request;

class ProductCreateTool extends BaseTool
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
        return '创建新商品。当用户明确表达“创建/新建/新增商品”时使用；即使用户在句子里带有“是否创建成功”“请确认是否创建”等问法，也属于创建流程。';
    }

    /**
     * 参数 Schema
     */
    public function schema($schema): array
    {
        return [
            'name' => $schema
                ->string()
                ->description('商品名称')
                ->required(),
            'description' => $schema
                ->string()
                ->description('商品描述'),
            'price' => $schema
                ->number()
                ->description('价格'),
            'quantity' => $schema
                ->integer()
                ->description('库存数量'),
            'active' => $schema
                ->boolean()
                ->description('是否在售')
                ->default(true),
            'images' => $schema->array()->items($schema->string())
                ->description('商品图片路径列表，使用 product_image_upload 返回的 path，第一张为主图'),
        ];
    }

    /**
     * 缺少必填字段时返回表单采集卡片，避免 Agent 用文字追问。
     */
    protected function preConfirmationValidation(array $input): ?string
    {
        if (trim((string) ($input['name'] ?? '')) === '') {
            return $this->toolResponse(
                success: true,
                data: [
                    'form_helper' => $this->buildProductCreateFormHelper($input),
                ],
                message: '',
                code: ToolResponseCode::SUCCESS,
                type: TypeInferenceRules::TYPE_CARD,
            );
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildProductCreateFormHelper(array $input): array
    {
        $initialValues = [];
        $uiKey         = 'admin.ai.ui.forms.product_create';

        foreach (['name', 'description', 'price', 'quantity', 'active'] as $key) {
            if (! array_key_exists($key, $input)) {
                continue;
            }

            $value = $input[$key];
            if ($value === null || $value === '') {
                continue;
            }

            $initialValues[$key] = $key === 'active' ? (bool) $value : $value;
        }

        return $this->buildFormHelper(
            title: trans("{$uiKey}.title"),
            fields: [
                [
                    'key'         => 'name',
                    'label'       => trans("{$uiKey}.fields.name"),
                    'type'        => 'text',
                    'required'    => true,
                    'placeholder' => trans("{$uiKey}.placeholders.name"),
                ],
                [
                    'key'         => 'description',
                    'label'       => trans("{$uiKey}.fields.description"),
                    'type'        => 'textarea',
                    'required'    => false,
                    'placeholder' => trans("{$uiKey}.placeholders.description"),
                ],
                [
                    'key'      => 'price',
                    'label'    => trans("{$uiKey}.fields.price"),
                    'type'     => 'number',
                    'required' => false,
                    'default'  => 0,
                    'min'      => 0,
                    'step'     => '0.01',
                    'layout'   => 'half',
                    'suffix'   => trans("{$uiKey}.suffix.price"),
                ],
                [
                    'key'      => 'quantity',
                    'label'    => trans("{$uiKey}.fields.quantity"),
                    'type'     => 'number',
                    'required' => false,
                    'default'  => 0,
                    'min'      => 0,
                    'step'     => 1,
                    'layout'   => 'half',
                    'suffix'   => trans("{$uiKey}.suffix.quantity"),
                ],
                [
                    'key'      => 'active',
                    'label'    => trans("{$uiKey}.fields.active"),
                    'type'     => 'checkbox',
                    'required' => false,
                    'default'  => true,
                ],
            ],
            submitLabel: trans("{$uiKey}.submit"),
            cancelLabel: trans('admin.ai.ui.common.cancel'),
            summary: trans("{$uiKey}.summary"),
            initialValues: $initialValues,
        );
    }

    /**
     * 处理逻辑
     */
    protected function doHandle(array $input): mixed
    {
        $request  = new Request($input);
        $name     = (string) $request->string('name');
        $price    = $request->has('price') ? (float) $input['price'] : 0.0;
        $quantity = $request->integer('quantity', 0);
        $content  = (string) $request->string('description', '');

        if ($name === '') {
            return $this->toolResponse(false, null, '商品名称不能为空', ToolResponseCode::PARAM_ERROR, TypeInferenceRules::TYPE_TEXT);
        }

        $images = validator($input, [
            'images'   => ['sometimes', 'array', 'list'],
            'images.*' => ['bail', 'required', 'string', new CatalogImagePath],
        ])->validate()['images'] ?? [];

        $data = [
            'active'       => $request->boolean('active', true),
            'descriptions' => $this->buildDescriptions($name, $content),
            'skus'         => [],
            'categories'   => [],
            'relations'    => [],
            'attributes'   => [],
            'images'       => $images,
        ];

        if ($request->has('price') || $request->has('quantity')) {
            $uniqueId     = bin2hex(random_bytes(4));
            $data['skus'] = [
                [
                    'sku'          => 'SKU-' . $uniqueId,
                    'model'        => 'MODEL-' . $uniqueId,
                    'price'        => $price,
                    'origin_price' => $price,
                    'cost_price'   => 0.0,
                    'quantity'     => $quantity,
                    'is_default'   => true,
                    'active'       => true,
                ],
            ];
        }

        $product = $this->productService->create($data);

        return $this->toolResponse(true, [
            'id'   => $product->id,
            'name' => $name,
        ], '', ToolResponseCode::SUCCESS, TypeInferenceRules::TYPE_TEXT);
    }

    protected function buildDescriptions(string $name, string $content): array
    {
        $descriptions = [];

        foreach ($this->resolveDescriptionLocales() as $locale) {
            $descriptions[$locale] = [
                'name'             => $name,
                'content'          => $content,
                'meta_title'       => '',
                'meta_description' => '',
                'meta_keywords'    => '',
            ];
        }

        return $descriptions;
    }

    protected function resolveDescriptionLocales(): array
    {
        $available = collect(locales())
            ->pluck('code')
            ->map(fn (mixed $code): string => $this->normalizeLocale((string) $code))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($available !== []) {
            return $available;
        }

        return [$this->resolveDescriptionLocale()];
    }

    protected function resolveDescriptionLocale(): string
    {
        $currentLocale = $this->normalizeLocale((string) locale());
        $baseLocale    = $this->normalizeLocale((string) system_setting('base.locale', 'en'));
        $available     = collect(locales())
            ->pluck('code')
            ->map(fn (mixed $code): string => $this->normalizeLocale((string) $code))
            ->filter()
            ->values();

        if ($currentLocale !== '' && ($available->isEmpty() || $available->contains($currentLocale))) {
            return $currentLocale;
        }

        if ($baseLocale !== '') {
            return $baseLocale;
        }

        return 'en';
    }

    protected function normalizeLocale(string $locale): string
    {
        return str_replace('-', '_', strtolower(trim($locale)));
    }
}
