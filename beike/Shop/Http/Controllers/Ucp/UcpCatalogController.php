<?php

namespace Beike\Shop\Http\Controllers\Ucp;

use App\Http\Controllers\Controller;
use Beike\Models\Product;
use Beike\Models\ProductSku;
use Beike\Repositories\ProductRepo;
use Beike\Shop\Services\Ucp\UcpCatalogMapper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UcpCatalogController extends Controller
{
    public function __construct(private readonly UcpCatalogMapper $mapper) {}

    public function search(Request $request): JsonResponse
    {
        $query   = (string) ($request->input('query') ?? $request->input('keyword') ?? '');
        $limit   = max(1, min((int) $request->input('limit', 20), 50));
        $page    = max(1, (int) $request->input('page', 1));

        $builder = ProductRepo::getBuilder([
            'keyword' => $query,
            'active'  => 1,
        ])->where('active', true);

        $products = $builder->paginate($limit, ['*'], 'page', $page);

        $items = $products->getCollection()->map(function (Product $product) {
            return $this->mapper->mapSearchItem($product);
        })->values()->all();

        $pagination = [
            'page'      => $products->currentPage(),
            'page_size' => $products->perPage(),
            'total'     => $products->total(),
        ];

        return response()->json([
            'ucp'        => $this->ucpOk(),
            'items'      => $items,
            'pagination' => $pagination,
        ]);
    }

    public function product(Request $request): JsonResponse
    {
        $productId = (int) ($request->input('id') ?? $request->input('product_id') ?? 0);

        if ($productId <= 0) {
            return response()->json($this->ucpError('INVALID_PRODUCT_ID', 'Missing or invalid product id'), 422);
        }

        $product = Product::query()->where('active', true)->find($productId);
        if (! $product) {
            return response()->json($this->ucpError('PRODUCT_NOT_FOUND', 'Product not found'), 404);
        }

        return response()->json([
            'ucp'     => $this->ucpOk(),
            'product' => $this->mapper->mapProduct($product),
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $skuIds = collect($request->input('sku_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values();
        $skuCodes = collect($request->input('skus', []))
            ->map(fn ($sku) => trim((string) $sku))
            ->filter()
            ->values();

        if ($skuIds->isEmpty()) {
            $singleSkuId = (int) ($request->input('sku_id') ?? 0);
            if ($singleSkuId > 0) {
                $skuIds = collect([$singleSkuId]);
            }
        }

        if ($skuCodes->isEmpty()) {
            $singleSku = trim((string) ($request->input('sku') ?? ''));
            if ($singleSku !== '') {
                $skuCodes = collect([$singleSku]);
            }
        }

        if ($skuIds->isEmpty() && $skuCodes->isEmpty()) {
            return response()->json($this->ucpError('INVALID_SKU_IDS', 'Missing sku ids'), 422);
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

        $skus = $skuQuery->get();

        $items = $skus->map(function (ProductSku $sku) {
            return $this->mapper->mapLookupItem($sku);
        })->values()->all();

        if (empty($items)) {
            return response()->json([
                'ucp'      => $this->ucpOk(),
                'items'    => [],
                'messages' => [[
                    'code'    => 'SKU_NOT_FOUND',
                    'message' => 'No sku matched the given input',
                ]],
            ]);
        }

        return response()->json([
            'ucp'   => $this->ucpOk(),
            'items' => $items,
        ]);
    }

    private function ucpOk(): array
    {
        return [
            'version' => '2026-04-08',
            'status'  => 'ok',
        ];
    }

    private function ucpError(string $code, string $message): array
    {
        return [
            'ucp' => [
                'version' => '2026-04-08',
                'status'  => 'error',
            ],
            'messages' => [[
                'code'    => $code,
                'message' => $message,
            ]],
            // Backward compatibility for current integrators.
            'error' => [
                'code'    => $code,
                'message' => $message,
            ],
        ];
    }
}
