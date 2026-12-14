<?php

namespace Beike\Ai\Services\Rendering;

use Illuminate\Support\Str;

class KeyLabelMapper
{
    private const LABEL_MAP = [
        'product_id'  => '商品ID',
        'order_id'    => '订单ID',
        'customer_id' => '客户ID',
        'price'       => '价格',
        'quantity'    => '数量',
        'status'      => '状态',
        'created_at'  => '创建时间',
        'updated_at'  => '更新时间',
        'name'        => '名称',
        'title'       => '标题',
        'description' => '描述',
        'image'       => '图片',
        'sku'         => 'SKU',
        'brand'       => '品牌',
    ];

    public static function humanize(string $key): string
    {
        if (isset(self::LABEL_MAP[$key])) {
            return self::LABEL_MAP[$key];
        }

        return Str::title(str_replace(['_', '-'], ' ', $key));
    }
}
