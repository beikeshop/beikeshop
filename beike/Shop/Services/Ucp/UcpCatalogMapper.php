<?php

namespace Beike\Shop\Services\Ucp;

use Beike\Models\Product;
use Beike\Models\ProductSku;
use Beike\Shop\Http\Resources\ProductDetail;
use Beike\Shop\Http\Resources\ProductSimple;

class UcpCatalogMapper
{
    public function mapSearchItem(Product $product): array
    {
        $simple = (new ProductSimple($product))->jsonSerialize();

        return [
            'id'          => (string) ($simple['id'] ?? $product->id),
            'title'       => (string) ($simple['name'] ?? ''),
            'description' => (string) data_get($product, 'description.content', ''),
            'url'         => (string) ($simple['url'] ?? ''),
            'image'       => (string) ($simple['image_format'] ?? $simple['image'] ?? ''),
            'price'       => [
                'amount'   => (float) ($simple['price'] ?? 0),
                'currency' => current_currency_code(),
                'display'  => (string) ($simple['price_format'] ?? ''),
            ],
            'available'   => (bool) ($simple['status'] ?? false),
            'metadata'    => [
                'sku_id' => (int) ($simple['sku_id'] ?? 0),
            ],
        ];
    }

    public function mapProduct(Product $product): array
    {
        $detail = (new ProductDetail($product))->jsonSerialize();

        $variants = collect($detail['skus'] ?? [])->map(function ($sku) {
            $skuCode = (string) ($sku['sku'] ?? '');
            $name    = trim((string) ($sku['name'] ?? ''));

            return [
                'id'          => (string) ($sku['id'] ?? ''),
                'sku'         => $skuCode,
                'name'        => $name !== '' ? $name : $skuCode,
                'price'       => [
                    'amount'   => (float) ($sku['price'] ?? 0),
                    'currency' => current_currency_code(),
                    'display'  => (string) ($sku['price_format'] ?? ''),
                ],
                'stock'       => (int) ($sku['quantity'] ?? 0),
                'available'   => ((int) ($sku['quantity'] ?? 0)) > 0,
            ];
        })->values()->all();

        return [
            'id'          => (string) ($detail['id'] ?? $product->id),
            'title'       => (string) ($detail['name'] ?? ''),
            'description' => (string) ($detail['description'] ?? ''),
            'images'      => collect($detail['images'] ?? [])->pluck('popup')->filter()->values()->all(),
            'attributes'  => $detail['attributes'] ?? [],
            'variants'    => $variants,
            'available'   => (bool) ($detail['active'] ?? false),
            'metadata'    => [
                'brand' => (string) ($detail['brand_name'] ?? ''),
            ],
        ];
    }

    public function mapLookupItem(ProductSku $sku): array
    {
        return [
            'sku_id'      => (string) $sku->id,
            'product_id'  => (string) $sku->product_id,
            'sku'         => (string) $sku->sku,
            'price'       => [
                'amount'   => (float) $sku->price,
                'currency' => current_currency_code(),
                'display'  => currency_format($sku->price),
            ],
            'stock'       => (int) $sku->quantity,
            'available'   => ((int) $sku->quantity) > 0 && (bool) optional($sku->product)->active,
            'updated_at'  => optional($sku->updated_at)->toAtomString(),
        ];
    }
}
