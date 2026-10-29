<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Models\User;
use Illuminate\Support\Str;
use Tests\Support\CheckoutFixture;
use Tests\Support\CommittedDatabase;
use Tests\Support\RunsConcurrentWriters;
use Tests\TestCase;

class AdminConcurrencyTest extends TestCase
{
    use CheckoutFixture, CommittedDatabase, RunsConcurrentWriters;

    public function test_stock_adjustment_and_checkout_cannot_spend_the_same_last_unit(): void
    {
        [$customer, $cart, $variant, $input, $context] = $this->checkoutFixture(1, 1);
        $admin = User::factory()->admin()->create();
        $first = $this->lockingWriter(['operation' => 'adjust', 'user_id' => $admin->id, 'variant_id' => $variant->id, 'delta' => -1, 'note' => 'Damaged last item', 'key' => (string) Str::uuid()], ['variant', $variant->id]);
        $second = $this->competingWriter(['operation' => 'place', 'user_id' => $customer->id, 'payload' => $input, 'context' => $context], $first);
        $this->assertSame('success', $this->writerResult($first)['result']);
        $this->assertSame('rejected', $this->writerResult($second)['result']);
        $this->assertSame(0, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertSame(1, $cart->items()->count());
    }

    public function test_concurrent_retries_apply_one_manual_adjustment(): void
    {
        [$customer, $cart, $variant] = $this->checkoutFixture();
        $admin = User::factory()->admin()->create();
        $packet = ['operation' => 'adjust', 'user_id' => $admin->id, 'variant_id' => $variant->id, 'delta' => 3, 'note' => 'Demo delivery', 'key' => (string) Str::uuid()];
        $first = $this->lockingWriter($packet, ['variant', $variant->id]);
        $second = $this->competingWriter($packet, $first);
        $a = $this->writerResult($first);
        $b = $this->writerResult($second);
        $this->assertSame('success', $a['result']);
        $this->assertSame($a, $b);
        $this->assertSame(13, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_fulfilment_and_cancellation_race_has_one_valid_winner(): void
    {
        foreach (['fulfil', 'cancel'] as $winner) {
            [$customer, $cart, $variant, $input, $context] = $this->checkoutFixture();
            $admin = User::factory()->admin()->create();
            $order = app(PlaceOrder::class)->execute($customer, $input, $context);
            $packet = ['user_id' => $admin->id, 'order_id' => $order->id];
            $first = $this->lockingWriter([...$packet, 'operation' => $winner], ['order', $order->id]);
            $second = $this->competingWriter([...$packet, 'operation' => $winner === 'fulfil' ? 'cancel' : 'fulfil'], $first);
            $this->assertSame('success', $this->writerResult($first)['result']);
            $this->assertSame('rejected', $this->writerResult($second)['result']);
            $this->assertSame($winner === 'fulfil' ? 'fulfilled' : 'cancelled', $order->fresh()->status);
            $this->assertSame($winner === 'fulfil' ? 8 : 10, $variant->fresh()->stock_quantity);
            $this->assertSame($winner === 'fulfil' ? 1 : 2, $order->stockMovements()->count());
        }
    }
}
