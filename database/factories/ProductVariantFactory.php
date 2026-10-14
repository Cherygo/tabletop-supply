<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => fake()->unique()->bothify('TT-????-#####'),
            'name' => 'Standard',
            'options' => ['Size' => 'Standard'],
            'price_minor' => 2400,
            'stock_quantity' => 10,
            'is_active' => true,
            'position' => 0,
        ];
    }
}
