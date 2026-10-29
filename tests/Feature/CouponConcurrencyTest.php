<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\User;
use App\Services\CouponQuote;
use App\Support\CartData;
use App\Support\CheckoutData;
use Tests\Support\CheckoutFixture;
use Tests\Support\CommittedDatabase;
use Tests\Support\RunsConcurrentWriters;
use Tests\TestCase;

class CouponConcurrencyTest extends TestCase
{
    use CheckoutFixture, CommittedDatabase, RunsConcurrentWriters;

    private function context(Cart $cart, array $input, Coupon $coupon): array
    {
        $cartData = CartData::from($cart);

        return ['key' => $input['checkout_key'], 'coupon_code' => $coupon->code, 'fingerprint' => CheckoutData::fingerprint($cartData, app(CouponQuote::class)->forCode($coupon->code, $cartData['subtotal_minor']))];
    }

    public function test_simultaneous_checkout_retries_redeem_once(): void
    {
        [$user, $cart, $variant, $input] = $this->checkoutFixture();
        $coupon = Coupon::factory()->create();
        $packet = ['operation' => 'place', 'user_id' => $user->id, 'payload' => $input, 'context' => $this->context($cart, $input, $coupon)];
        $first = $this->lockingWriter($packet, ['user', $user->id]);
        $second = $this->competingWriter($packet, $first);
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
        $first = $this->lockingWriter(['operation' => 'place', 'user_id' => $user->id, 'payload' => $input, 'context' => $this->context($cart, $input, $coupon)], ['variant', $variant->id]);
        $second = $this->competingWriter(['operation' => 'place', 'user_id' => $other->id, 'payload' => $input, 'context' => $this->context($otherCart, $input, $coupon)], $first);
        $results = [$this->writerResult($first), $this->writerResult($second)];
        $this->assertSame(['success', 'rejected'], array_column($results, 'result'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('coupon_redemptions', 1);
        $this->assertSame(0, $variant->fresh()->stock_quantity);
    }

    public function test_coupon_deactivation_and_purchase_serialize_without_using_a_stale_rule(): void
    {
        [$user, $cart, $variant, $input] = $this->checkoutFixture();
        $coupon = Coupon::factory()->create();
        $context = $this->context($cart, $input, $coupon);
        $first = $this->lockingWriter(['operation' => 'deactivate', 'coupon_id' => $coupon->id], ['coupon', $coupon->id]);
        $second = $this->competingWriter(['operation' => 'place', 'user_id' => $user->id, 'payload' => $input, 'context' => $context], $first);
        $this->assertSame('success', $this->writerResult($first)['result']);
        $this->assertSame('rejected', $this->writerResult($second)['result']);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('coupon_redemptions', 0);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertSame(2, $cart->items()->sum('quantity'));
    }
}
