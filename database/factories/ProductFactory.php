<?php

namespace Database\Factories;

use Beike\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Product>
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'active' => true,
            'images' => [],
            'video' => '',
            'position' => 0,
            'brand_id' => 0,
            'tax_class_id' => 0,
            'weight' => 0,
            'weight_class' => 0,
            'shipping' => true,
            'variables' => [],
        ];
    }

    /**
     * 创建非活跃商品
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'active' => false,
        ]);
    }
}
