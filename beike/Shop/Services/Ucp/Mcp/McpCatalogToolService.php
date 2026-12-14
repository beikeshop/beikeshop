<?php

namespace Beike\Shop\Services\Ucp\Mcp;

use Beike\Models\Category;
use Beike\Models\Product;
use Beike\Models\ProductSku;
use Beike\Repositories\ProductRepo;
use Beike\Shop\Services\Ucp\UcpCatalogMapper;

class McpCatalogToolService
{
    public function __construct(private readonly UcpCatalogMapper $mapper) {}

    public function listCategories(array $args): array
    {
        $limit = max(1, min((int) ($args['limit'] ?? 100), 500));

        $categories = Category::query()
            ->where('active', true)
            ->with('description')
            ->orderBy('parent_id')
            ->orderBy('position')
            ->limit($limit)
            ->get();

        $items = $categories->map(function (Category $category) {
            return [
                'id'        => (int) $category->id,
                'parent_id' => (int) $category->parent_id,
                'name'      => (string) ($category->description->name ?? ''),
                'url'       => (string) ($category->url ?? ''),
            ];
        })->values()->all();

        return [
            'items' => $items,
            'total' => count($items),
        ];
    }

    public function searchProducts(array $args): array
    {
        $query = (string) ($args['query'] ?? $args['keyword'] ?? '');
        $limit = max(1, min((int) ($args['limit'] ?? 20), 50));
        $page  = max(1, (int) ($args['page'] ?? 1));

        $builder = ProductRepo::getBuilder([
            'keyword' => $query,
            'active'  => 1,
        ])->where('active', true);

        $products = $builder->paginate($limit, ['*'], 'page', $page);
        $items    = $products->getCollection()->map(fn (Product $product) => $this->mapper->mapSearchItem($product))->values()->all();

        return [
            'items'      => $items,
            'pagination' => [
                'page'      => $products->currentPage(),
                'page_size' => $products->perPage(),
                'total'     => $products->total(),
            ],
        ];
    }

    public function searchByCategory(array $args): array
    {
        $categoryId   = (int) ($args['category_id'] ?? 0);
        $categoryName = trim((string) ($args['category_name'] ?? ''));
        $limit        = max(1, min((int) ($args['limit'] ?? 20), 50));
        $page         = max(1, (int) ($args['page'] ?? 1));

        if ($categoryId <= 0 && $categoryName === '') {
            return [
                'error' => [
                    'code'    => 'INVALID_CATEGORY_INPUT',
                    'message' => 'Provide category_id or category_name',
                ],
            ];
        }

        if ($categoryId <= 0 && $categoryName !== '') {
            $matched = Category::query()
                ->where('active', true)
                ->whereHas('description', function ($query) use ($categoryName) {
                    $query->where('name', 'like', '%' . $categoryName . '%');
                })
                ->with('description')
                ->orderBy('id')
                ->first();

            if (! $matched) {
                return [
                    'error' => [
                        'code'    => 'CATEGORY_NOT_FOUND',
                        'message' => 'Category not found',
                    ],
                ];
            }

            $categoryId = (int) $matched->id;
        }

        $category = Category::query()->find($categoryId);
        if (! $category) {
            return [
                'error' => [
                    'code'    => 'CATEGORY_NOT_FOUND',
                    'message' => 'Category not found',
                ],
            ];
        }

        $products = ProductRepo::getBuilder([
            'category_id' => $categoryId,
            'active'      => 1,
        ])->where('active', true)->paginate($limit, ['*'], 'page', $page);

        $items = $products->getCollection()->map(fn (Product $product) => $this->mapper->mapSearchItem($product))->values()->all();

        return [
            'items'    => $items,
            'category' => [
                'id'   => $categoryId,
                'name' => (string) ($category->description->name ?? ''),
            ],
            'pagination' => [
                'page'      => $products->currentPage(),
                'page_size' => $products->perPage(),
                'total'     => $products->total(),
            ],
        ];
    }

    public function filterByPrice(array $args): array
    {
        $minPrice = isset($args['min_price']) ? (float) $args['min_price'] : null;
        $maxPrice = isset($args['max_price']) ? (float) $args['max_price'] : null;
        $limit    = max(1, min((int) ($args['limit'] ?? 20), 50));
        $page     = max(1, (int) ($args['page'] ?? 1));

        if ($minPrice === null && $maxPrice === null) {
            return [
                'error' => [
                    'code'    => 'INVALID_PRICE_RANGE',
                    'message' => 'At least one of min_price or max_price is required',
                ],
            ];
        }

        $builder = ProductRepo::getBuilder([
            'active' => 1,
        ])->where('active', true);

        if ($minPrice !== null) {
            $builder->whereHas('masterSku', function ($query) use ($minPrice) {
                $query->where('price', '>=', $minPrice);
            });
        }

        if ($maxPrice !== null) {
            $builder->whereHas('masterSku', function ($query) use ($maxPrice) {
                $query->where('price', '<=', $maxPrice);
            });
        }

        $products = $builder->paginate($limit, ['*'], 'page', $page);
        $items    = $products->getCollection()->map(fn (Product $product) => $this->mapper->mapSearchItem($product))->values()->all();

        return [
            'items'   => $items,
            'filters' => [
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
            ],
            'pagination' => [
                'page'      => $products->currentPage(),
                'page_size' => $products->perPage(),
                'total'     => $products->total(),
            ],
        ];
    }

    public function lookupStock(array $args): array
    {
        $skuIds = collect($args['sku_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values();
        $skuCodes = collect($args['skus'] ?? [])
            ->map(fn ($sku) => trim((string) $sku))
            ->filter()
            ->values();

        if ($skuIds->isEmpty()) {
            $singleSkuId = (int) ($args['sku_id'] ?? 0);
            if ($singleSkuId > 0) {
                $skuIds = collect([$singleSkuId]);
            }
        }

        if ($skuCodes->isEmpty()) {
            $singleSku = trim((string) ($args['sku'] ?? ''));
            if ($singleSku !== '') {
                $skuCodes = collect([$singleSku]);
            }
        }

        if ($skuIds->isEmpty() && $skuCodes->isEmpty()) {
            return [
                'error' => [
                    'code'    => 'INVALID_SKU_INPUT',
                    'message' => 'Missing sku identifiers',
                ],
            ];
        }

        $skuQuery = ProductSku::query()->with('product:id,active');
        $skuQuery->where(function ($query) use ($skuIds, $skuCodes) {
            if ($skuIds->isNotEmpty()) {
                $query->orWhereIn('id', $skuIds->all());
            }
            if ($skuCodes->isNotEmpty()) {
                $query->orWhereIn('sku', $skuCodes->all());
            }
        });

        $items = $skuQuery->get()->map(fn (ProductSku $sku) => $this->mapper->mapLookupItem($sku))->values()->all();

        return [
            'items' => $items,
            'found' => count($items),
        ];
    }
}
