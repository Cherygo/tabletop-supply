<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

class StockMovementFactory extends Factory
{
    public function definition(): array
    {
        return ['order_id' => Order::factory(), 'product_variant_id' => ProductVariant::factory(), 'reason' => 'checkout', 'quantity_delta' => -1, 'stock_before' => 10, 'stock_after' => 9];
    }
}
