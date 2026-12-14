<?php

namespace Beike\Shop\Http\Controllers\Ucp\Mcp;

use App\Http\Controllers\Controller;
use Beike\Shop\Services\Ucp\Mcp\McpCatalogToolService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class McpToolController extends Controller
{
    public function __construct(private readonly McpCatalogToolService $service) {}

    public function tools(): JsonResponse
    {
        return response()->json([
            'tools' => [
                [
                    'name'        => 'catalog_search_products',
                    'description' => 'Search products by keyword',
                    'inputSchema' => [
                        'type'       => 'object',
                        'properties' => [
                            'query' => ['type' => 'string', 'description' => 'Search query'],
                            'page'  => ['type' => 'integer', 'minimum' => 1, 'default' => 1],
                            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20],
                        ],
                    ],
                ],
                [
                    'name'        => 'catalog_list_categories',
                    'description' => 'List active categories for category-based search',
                    'inputSchema' => [
                        'type'       => 'object',
                        'properties' => [
                            'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 500, 'default' => 100],
                        ],
                    ],
                ],
                [
                    'name'        => 'catalog_search_by_category',
                    'description' => 'Search products by category id or category name',
                    'inputSchema' => [
                        'type'       => 'object',
                        'properties' => [
                            'category_id'   => ['type' => 'integer', 'minimum' => 1],
                            'category_name' => ['type' => 'string'],
                            'page'          => ['type' => 'integer', 'minimum' => 1, 'default' => 1],
                            'limit'         => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20],
                        ],
                    ],
                ],
                [
                    'name'        => 'catalog_filter_by_price',
                    'description' => 'Filter products by min/max price',
                    'inputSchema' => [
                        'type'       => 'object',
                        'properties' => [
                            'min_price' => ['type' => 'number'],
                            'max_price' => ['type' => 'number'],
                            'page'      => ['type' => 'integer', 'minimum' => 1, 'default' => 1],
                            'limit'     => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20],
                        ],
                    ],
                ],
                [
                    'name'        => 'catalog_lookup_stock',
                    'description' => 'Lookup stock and latest price by sku id or sku code',
                    'inputSchema' => [
                        'type'       => 'object',
                        'properties' => [
                            'sku_id'  => ['type' => 'integer', 'minimum' => 1],
                            'sku_ids' => ['type' => 'array', 'items' => ['type' => 'integer', 'minimum' => 1]],
                            'sku'     => ['type' => 'string'],
                            'skus'    => ['type' => 'array', 'items' => ['type' => 'string']],
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function call(Request $request): JsonResponse
    {
        $tool = (string) $request->input('tool', '');
        $args = (array) $request->input('arguments', []);

        $result = match ($tool) {
            'catalog_search_products'    => $this->service->searchProducts($args),
            'catalog_list_categories'    => $this->service->listCategories($args),
            'catalog_search_by_category' => $this->service->searchByCategory($args),
            'catalog_filter_by_price'    => $this->service->filterByPrice($args),
            'catalog_lookup_stock'       => $this->service->lookupStock($args),
            default                      => [
                'error' => [
                    'code'    => 'TOOL_NOT_FOUND',
                    'message' => "Unknown tool: {$tool}",
                ],
            ],
        };

        $isError = isset($result['error']);

        return response()->json([
            'success' => ! $isError,
            'tool'    => $tool,
            'result'  => $result,
        ], $isError ? 422 : 200);
    }
}
