<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Support\CartData;
use App\Support\CheckoutData;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class CheckoutConcurrencyTest extends TestCase
{
    use CheckoutFixture, DatabaseMigrations;

    public function test_two_customers_competing_for_the_last_item_cannot_oversell(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture(1, 1);
        $other = User::factory()->create();
        $otherCart = Cart::factory()->for($other)->create();
        CartItem::factory()->for($otherCart)->create(['product_variant_id' => $variant->id]);
        $otherContext = ['key' => $input['checkout_key'], 'fingerprint' => CheckoutData::fingerprint(CartData::from($otherCart))];
        $first = $this->writer(['user_id' => $user->id, 'variant_id' => $variant->id, 'payload' => $input, 'context' => $context, 'lock' => 'variant', 'hold_lock' => true]);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer(['user_id' => $other->id, 'payload' => $input, 'context' => $otherContext]);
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
        $packet = ['user_id' => $user->id, 'payload' => $input, 'context' => $context, 'lock' => 'user'];
        $first = $this->writer([...$packet, 'hold_lock' => true]);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer($packet);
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
        $packet = ['operation' => 'cancel', 'order_id' => $order->id, 'lock' => 'order'];
        $first = $this->writer([...$packet, 'hold_lock' => true]);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer($packet);
        $a = $this->writerResult($first);
        $b = $this->writerResult($second);
        $this->assertSame('success', $a['result']);
        $this->assertSame($a, $b);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    private function writer(array $packet): array
    {
        $process = proc_open([PHP_BINARY, base_path('tests/Support/checkout-writer.php')], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, base_path());
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 15);
        fwrite($pipes[0], json_encode([...['connection' => config('database.connections.pgsql'), 'store' => config('store'), 'operation' => 'place', 'hold_lock' => false], ...$packet], JSON_THROW_ON_ERROR));
        fclose($pipes[0]);

        return [$process, $pipes];
    }

    private function writerResult(array $writer): array
    {
        [$process, $pipes] = $writer;
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $this->assertSame(0, proc_close($process), $errors);

        return json_decode(trim($output), true, flags: JSON_THROW_ON_ERROR);
    }
}
