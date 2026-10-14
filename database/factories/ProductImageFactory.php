<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'path' => 'storefront/aether-dice-960.webp',
            'small_path' => 'storefront/aether-dice-480.webp',
            'alt' => 'Ivory polyhedral dice',
            'position' => 0,
        ];
    }
}
