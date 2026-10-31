<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Tests\Support\CommittedDatabase;
use Tests\Support\RunsConcurrentWriters;
use Tests\TestCase;

class CartConcurrencyTest extends TestCase
{
    use CommittedDatabase, RunsConcurrentWriters;

    public function test_simultaneous_additions_combine_without_lost_updates_or_duplicate_lines(): void
    {
        // Separate committed PostgreSQL connections exercise the parent-cart lock.
        $cart = Cart::factory()->create();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 10]);
        $packet = ['operation' => 'add', 'cart_id' => $cart->id, 'variant_id' => $variant->id];
        $first = $this->lockingWriter($packet, ['cart', $cart->id]);
        $second = $this->competingWriter($packet, $first);
        $this->assertSame('success', $this->writerResult($first)['result']);
        $this->assertSame('success', $this->writerResult($second)['result']);
        $this->assertSame(1, CartItem::where('cart_id', $cart->id)->count());
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
    }
}
