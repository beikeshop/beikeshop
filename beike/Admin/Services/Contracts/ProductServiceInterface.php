<?php

namespace Beike\Admin\Services\Contracts;

use Beike\Models\Product;

/**
 * 商品服务接口
 * 用于 AI 工具等解耦场景
 */
interface ProductServiceInterface
{
    /**
     * 创建商品
     *
     * @param array $data 商品数据
     * @return Product 创建的商品
     * @throws \Exception 创建失败时抛出
     */
    public function create(array $data): Product;

    /**
     * 更新商品
     *
     * @param Product $product 要更新的商品
     * @param array   $data    更新数据
     * @return Product 更新后的商品
     * @throws \Exception 更新失败时抛出
     */
    public function update(Product $product, array $data): Product;

    /**
     * 删除商品（软删除）
     *
     * @param Product $product 要删除的商品
     * @return bool 删除结果
     */
    public function delete(Product $product): bool;
}
