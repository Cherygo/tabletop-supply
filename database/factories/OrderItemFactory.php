<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return ['order_id' => Order::factory(), 'product_variant_id' => ProductVariant::factory(), 'product_name' => 'Example Dice', 'variant_name' => 'Ivory', 'sku' => 'DEMO-IVORY', 'options' => ['Colour' => 'Ivory'], 'image_path' => null, 'unit_price_minor' => 2400, 'quantity' => 1, 'total_minor' => 2400];
    }
}
