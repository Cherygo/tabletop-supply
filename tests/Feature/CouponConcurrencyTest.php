<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\User;
use App\Services\CouponQuote;
use App\Support\CartData;
use App\Support\CheckoutData;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class CouponConcurrencyTest extends TestCase
{
    use CheckoutFixture, DatabaseMigrations;

    protected function tearDown(): void
    {
        // Only committed race fixtures on the dedicated test database are removed.
        // The prior schema cannot represent discounted historical orders.
        $this->assertSame('tabletop_supply_test', DB::connection()->getDatabaseName());
        DB::statement('TRUNCATE coupon_redemptions, stock_movements, order_items, orders RESTART IDENTITY CASCADE');
        parent::tearDown();
    }

    private function context(Cart $cart, array $input, Coupon $coupon): array
    {
        $cartData = CartData::from($cart);

        return ['key' => $input['checkout_key'], 'coupon_code' => $coupon->code, 'fingerprint' => CheckoutData::fingerprint($cartData, app(CouponQuote::class)->forCode($coupon->code, $cartData['subtotal_minor']))];
    }

    public function test_simultaneous_checkout_retries_redeem_once(): void
    {
        [$user, $cart, $variant, $input] = $this->checkoutFixture();
        $coupon = Coupon::factory()->create();
        $packet = ['user_id' => $user->id, 'payload' => $input, 'context' => $this->context($cart, $input, $coupon)];
        $first = $this->writer([...$packet, 'hold_lock' => true]);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer($packet);
        $a = $this->writerResult($first);
        $b = $this->writerResult($second);
        $this->assertSame('success', $a['result']);
        $this->assertSame($a, $b);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('coupon_redemptions', 1);
        $this->assertSame(8, $variant->fresh()->stock_quantity);
    }

    public function test_two_discounted_purchases_cannot_redeem_for_the_same_last_unit(): void
    {
        [$user, $cart, $variant, $input] = $this->checkoutFixture(1, 1);
        $other = User::factory()->create();
        $otherCart = Cart::factory()->for($other)->create();
        CartItem::factory()->for($otherCart)->create(['product_variant_id' => $variant->id]);
        $coupon = Coupon::factory()->create();
        $first = $this->writer(['user_id' => $user->id, 'payload' => $input, 'context' => $this->context($cart, $input, $coupon), 'hold_lock' => true]);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer(['user_id' => $other->id, 'payload' => $input, 'context' => $this->context($otherCart, $input, $coupon)]);
        $results = [$this->writerResult($first), $this->writerResult($second)];
        $this->assertEqualsCanonicalizing(['success', 'rejected'], array_column($results, 'result'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('coupon_redemptions', 1);
        $this->assertSame(0, $variant->fresh()->stock_quantity);
    }

    public function test_coupon_deactivation_and_purchase_serialize_without_using_a_stale_rule(): void
    {
        [$user, $cart, $variant, $input] = $this->checkoutFixture();
        $coupon = Coupon::factory()->create();
        $context = $this->context($cart, $input, $coupon);
        $first = $this->writer(['operation' => 'deactivate', 'coupon_id' => $coupon->id]);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer(['user_id' => $user->id, 'payload' => $input, 'context' => $context]);
        $this->assertSame('success', $this->writerResult($first)['result']);
        $this->assertSame('rejected', $this->writerResult($second)['result']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('coupon_redemptions', 0);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertSame(2, $cart->items()->sum('quantity'));
    }

    private function writer(array $packet): array
    {
        $process = proc_open([PHP_BINARY, base_path('tests/Support/coupon-writer.php')], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, base_path());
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
