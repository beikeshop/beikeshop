<?php

namespace Database\Factories;

use Beike\Models\ProductDescription;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductDescriptionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<ProductDescription>
     */
    protected $model = ProductDescription::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'locale' => 'zh-cn',
            'name' => $this->faker->word(),
            'content' => $this->faker->paragraph(),
            'meta_title' => '',
            'meta_description' => '',
            'meta_keywords' => '',
        ];
    }
}
