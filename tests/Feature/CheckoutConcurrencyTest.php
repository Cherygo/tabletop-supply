<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Support\CartData;
use App\Support\CheckoutData;
use Tests\Support\CheckoutFixture;
use Tests\Support\CommittedDatabase;
use Tests\Support\RunsConcurrentWriters;
use Tests\TestCase;

class CheckoutConcurrencyTest extends TestCase
{
    use CheckoutFixture, CommittedDatabase, RunsConcurrentWriters;

    public function test_two_customers_competing_for_the_last_item_cannot_oversell(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture(1, 1);
        $other = User::factory()->create();
        $otherCart = Cart::factory()->for($other)->create();
        CartItem::factory()->for($otherCart)->create(['product_variant_id' => $variant->id]);
        $otherContext = ['key' => $input['checkout_key'], 'fingerprint' => CheckoutData::fingerprint(CartData::from($otherCart))];
        $first = $this->lockingWriter(['operation' => 'place', 'user_id' => $user->id, 'payload' => $input, 'context' => $context], ['variant', $variant->id]);
        $second = $this->competingWriter(['operation' => 'place', 'user_id' => $other->id, 'payload' => $input, 'context' => $otherContext], $first);
        $results = [$this->writerResult($first), $this->writerResult($second)];
        $this->assertSame(['success', 'rejected'], array_column($results, 'result'));
        $this->assertSame(0, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertSame(1, $otherCart->items()->count());
    }

    public function test_simultaneous_retries_place_one_order_and_decrement_once(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $packet = ['operation' => 'place', 'user_id' => $user->id, 'payload' => $input, 'context' => $context];
        $first = $this->lockingWriter($packet, ['user', $user->id]);
        $second = $this->competingWriter($packet, $first);
        $a = $this->writerResult($first);
        $b = $this->writerResult($second);
        $this->assertSame('success', $a['result']);
        $this->assertSame($a, $b);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertSame(8, $variant->fresh()->stock_quantity);
    }

    public function test_simultaneous_cancellations_restore_stock_once(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $packet = ['operation' => 'cancel', 'order_id' => $order->id];
        $first = $this->lockingWriter($packet, ['order', $order->id]);
        $second = $this->competingWriter($packet, $first);
        $a = $this->writerResult($first);
        $b = $this->writerResult($second);
        $this->assertSame('success', $a['result']);
        $this->assertSame($a, $b);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 2);
    }
}
