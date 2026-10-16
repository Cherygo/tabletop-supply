<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function rejected(callable $write): void
    {
        try {
            DB::transaction($write);
            $this->fail('PostgreSQL should reject this write.');
        } catch (QueryException $error) {
            $this->assertNotEmpty($error->getMessage());
        }
    }

    public function test_order_totals_customer_keys_and_transitions_are_constrained(): void
    {
        $this->rejected(fn () => Order::factory()->create(['total_minor' => 1]));
        $order = Order::factory()->create();
        $this->rejected(fn () => Order::factory()->create(['user_id' => $order->user_id, 'checkout_key' => $order->checkout_key]));
        $this->rejected(fn () => $order->update(['total_minor' => 4000, 'subtotal_minor' => 3500]));
        $this->rejected(fn () => $order->update(['address_snapshot' => ['city' => 'Changed']]));
        $order->refresh()->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->rejected(fn () => $order->update(['status' => 'placed', 'cancelled_at' => null]));
    }

    public function test_line_and_movement_snapshots_are_immutable_and_balanced(): void
    {
        $this->rejected(fn () => OrderItem::factory()->create(['total_minor' => 1]));
        $item = OrderItem::factory()->create();
        $this->rejected(fn () => $item->update(['product_name' => 'Changed']));
        $this->rejected(fn () => StockMovement::factory()->create(['stock_after' => -1]));
        $movement = StockMovement::factory()->create();
        $this->rejected(fn () => $movement->update(['reason' => 'cancellation']));
        $this->rejected(fn () => StockMovement::factory()->create(['order_id' => $movement->order_id, 'product_variant_id' => $movement->product_variant_id]));
    }
}
