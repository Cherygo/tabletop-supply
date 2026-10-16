<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class AdminConcurrencyTest extends TestCase
{
    use CheckoutFixture, DatabaseMigrations;

    protected function tearDown(): void
    {
        // These are committed fixtures on the isolated test database. The old
        // schema cannot represent manual adjustments during the migration rollback.
        $this->assertSame('tabletop_supply_test', DB::connection()->getDatabaseName());
        DB::table('stock_movements')->where('reason', 'adjustment')->delete();
        parent::tearDown();
    }

    public function test_stock_adjustment_and_checkout_cannot_spend_the_same_last_unit(): void
    {
        [$customer, $cart, $variant, $input, $context] = $this->checkoutFixture(1, 1);
        $admin = User::factory()->admin()->create();
        $first = $this->writer(['operation' => 'adjust', 'user_id' => $admin->id, 'variant_id' => $variant->id, 'delta' => -1, 'note' => 'Damaged last item', 'key' => (string) Str::uuid(), 'lock' => 'variant', 'hold_lock' => true]);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer(['operation' => 'place', 'user_id' => $customer->id, 'payload' => $input, 'context' => $context]);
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
        $packet = ['operation' => 'adjust', 'user_id' => $admin->id, 'variant_id' => $variant->id, 'delta' => 3, 'note' => 'Demo delivery', 'key' => (string) Str::uuid(), 'lock' => 'variant'];
        $first = $this->writer([...$packet, 'hold_lock' => true]);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer($packet);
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
            $packet = ['user_id' => $admin->id, 'order_id' => $order->id, 'lock' => 'order'];
            $first = $this->writer([...$packet, 'operation' => $winner, 'hold_lock' => true]);
            $this->assertSame("locked\n", fgets($first[1][1]));
            $second = $this->writer([...$packet, 'operation' => $winner === 'fulfil' ? 'cancel' : 'fulfil']);
            $this->assertSame('success', $this->writerResult($first)['result']);
            $this->assertSame('rejected', $this->writerResult($second)['result']);
            $this->assertSame($winner === 'fulfil' ? 'fulfilled' : 'cancelled', $order->fresh()->status);
            $this->assertSame($winner === 'fulfil' ? 8 : 10, $variant->fresh()->stock_quantity);
            $this->assertSame($winner === 'fulfil' ? 1 : 2, $order->stockMovements()->count());
        }
    }

    private function writer(array $packet): array
    {
        $process = proc_open([PHP_BINARY, base_path('tests/Support/admin-writer.php')], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, base_path());
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 15);
        fwrite($pipes[0], json_encode(['connection' => config('database.connections.pgsql'), 'store' => config('store'), 'hold_lock' => false, ...$packet], JSON_THROW_ON_ERROR));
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
