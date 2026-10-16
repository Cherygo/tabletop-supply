<?php

namespace Tests\Feature;

use App\Actions\CancelOrder;
use App\Actions\PlaceOrder;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\RelationManagers\RedemptionsRelationManager;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\User;
use App\Services\CouponQuote;
use App\Support\CartData;
use App\Support\CheckoutData;
use Database\Seeders\DemoCouponSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use CheckoutFixture, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function quotedCheckout(): array
    {
        [$user, $cart, $variant, $input] = $this->checkoutFixture();
        $coupon = Coupon::factory()->create(['code' => 'NEXT10', 'minimum_subtotal_minor' => 3000]);
        $this->actingAs($user)->post(route('checkout.coupon.store'), ['code' => ' next10 '])->assertRedirect(route('checkout.create'))->assertSessionHasNoErrors();
        $this->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page->where('coupon.code', 'NEXT10')->where('coupon.discount_minor', 490)->where('shippingMinor', 500));
        $input['checkout_key'] = session('checkout_context.key');

        return [$user, $cart, $variant, $input, session('checkout_context'), $coupon];
    }

    public function test_coupon_checkout_saves_server_calculated_discount_and_one_redemption(): void
    {
        [$user, $cart, $variant, $input, $context, $coupon] = $this->quotedCheckout();
        $this->post(route('checkout.store'), [...$input, 'discount_minor' => 4900, 'coupon_code' => 'FORGED', 'total_minor' => 0])->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertSame(490, $order->discount_minor);
        $this->assertSame(4910, $order->total_minor);
        $this->assertSame('NEXT10', $order->coupon_code);
        $this->assertSame(10, $order->coupon_percentage);
        $this->assertSame(8, $variant->fresh()->stock_quantity);
        $this->assertSame(0, $cart->items()->count());
        $this->assertDatabaseHas('coupon_redemptions', ['coupon_id' => $coupon->id, 'user_id' => $user->id, 'order_id' => $order->id, 'discount_minor' => 490]);
        $this->assertNull(session('checkout_coupon'));
        $this->get(route('orders.show', $order))->assertInertia(fn (Assert $page) => $page->where('order.coupon_code', 'NEXT10')->where('order.discount_minor', 490)->where('order.total_minor', 4910));
    }

    public function test_unknown_expired_inactive_and_below_minimum_codes_do_not_change_cart_or_stock(): void
    {
        [$user, $cart, $variant] = $this->checkoutFixture();
        Coupon::factory()->create(['code' => 'EXPIRED', 'expires_at' => now()]);
        Coupon::factory()->create(['code' => 'INACTIVE', 'is_active' => false]);
        Coupon::factory()->create(['code' => 'MINIMUM', 'minimum_subtotal_minor' => 4901]);
        $this->actingAs($user);
        foreach (['MISSING', 'EXPIRED', 'INACTIVE', 'MINIMUM', ['BAD']] as $code) {
            $this->post(route('checkout.coupon.store'), ['code' => $code])->assertSessionHasErrors('code');
        }
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertSame(2, $cart->items()->sum('quantity'));
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('coupon_redemptions', 0);
        $this->assertNull(session('checkout_coupon'));
    }

    public function test_discount_rounds_half_up_in_cents_and_never_discounts_shipping(): void
    {
        $coupon = Coupon::factory()->create();
        foreach ([[101, 50, 51], [1, 1, 0], [99, 100, 99], [4900, 10, 490]] as [$subtotal, $percentage, $expected]) {
            $coupon->update(['percentage' => $percentage]);
            $this->assertSame($expected, app(CouponQuote::class)->forCode($coupon->code, $subtotal)['discount_minor']);
        }
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $coupon->update(['percentage' => 100]);
        $context = [...$context, 'coupon_code' => $coupon->code, 'fingerprint' => CheckoutData::fingerprint(CartData::from($cart), app(CouponQuote::class)->forCode($coupon->code, 4900))];
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $this->assertSame(500, $order->total_minor);
    }

    public function test_applying_a_new_code_replaces_the_previous_coupon_and_removal_refreshes_the_quote(): void
    {
        $this->quotedCheckout();
        $oldKey = session('checkout_context.key');
        Coupon::factory()->create(['code' => 'SECOND20', 'percentage' => 20]);
        $this->post(route('checkout.coupon.store'), ['code' => 'SECOND20'])->assertSessionHasNoErrors();
        $this->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page->where('coupon.code', 'SECOND20')->where('coupon.discount_minor', 980));
        $this->assertNotSame($oldKey, session('checkout_context.key'));
        $this->delete(route('checkout.coupon.destroy'))->assertSessionHasNoErrors();
        $this->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page->where('coupon', null)->where('appliedCouponCode', null));
    }

    public function test_expiry_or_rule_changes_after_review_reject_checkout_without_consuming_anything(): void
    {
        [$user, $cart, $variant, $input, $context, $coupon] = $this->quotedCheckout();
        $coupon->update(['percentage' => 20]);
        $this->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $coupon->update(['expires_at' => now()->subSecond()]);
        $this->post(route('checkout.store'), $input)->assertSessionHasErrors('coupon');
        $this->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page->where('coupon', null)->where('appliedCouponCode', 'NEXT10')->where('couponIssue', fn ($value) => str_contains($value, 'expired')));
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('coupon_redemptions', 0);
    }

    public function test_declines_do_not_redeem_and_retries_after_expiry_return_the_original_order(): void
    {
        [$user, $cart, $variant, $input, $context, $coupon] = $this->quotedCheckout();
        $this->post(route('checkout.store'), [...$input, 'payment_outcome' => 'decline'])->assertSessionHasErrors('payment_outcome');
        $this->assertDatabaseCount('coupon_redemptions', 0);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->post(route('checkout.store'), $input)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $coupon->update(['is_active' => false, 'expires_at' => now()->subDay()]);
        $this->post(route('checkout.store'), $input)->assertRedirect(route('orders.show', $order));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('coupon_redemptions', 1);
        $this->assertSame(8, $variant->fresh()->stock_quantity);
    }

    public function test_cancelled_orders_keep_discount_history_and_cannot_rewrite_snapshots_or_redemptions(): void
    {
        [$user, $cart, $variant, $input, $context, $coupon] = $this->quotedCheckout();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $coupon->update(['code' => 'RENAMED', 'percentage' => 50]);
        app(CancelOrder::class)->execute($order);
        $this->assertSame(490, $order->fresh()->discount_minor);
        $this->assertSame('NEXT10', $order->fresh()->coupon_code);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        foreach ([fn () => $order->update(['coupon_code' => 'RENAMED']), fn () => CouponRedemption::first()->update(['discount_minor' => 0]), fn () => CouponRedemption::first()->delete()] as $change) {
            try {
                DB::transaction($change);
                $this->fail('Audit record changed.');
            } catch (QueryException) {
                $this->assertDatabaseCount('coupon_redemptions', 1);
            }
        }
    }

    public function test_client_coupon_fields_cannot_apply_a_coupon_without_a_server_quote(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        Coupon::factory()->create(['code' => 'FREE100', 'percentage' => 100]);
        $this->actingAs($user)->withSession(['checkout_context' => $context])->post(route('checkout.store'), [...$input, 'coupon_code' => 'FREE100', 'discount_minor' => 4900])->assertSessionHasNoErrors();
        $this->assertSame(5400, Order::first()->total_minor);
        $this->assertDatabaseCount('coupon_redemptions', 0);
    }

    public function test_admin_manages_coupon_rules_while_customers_and_invalid_rules_are_rejected(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(CreateCoupon::class)->fillForm(['code' => ' demo15 ', 'percentage' => 15, 'minimum_subtotal_minor' => '30.00', 'expires_at' => null, 'is_active' => true])->call('create')->assertHasNoFormErrors();
        $coupon = Coupon::firstOrFail();
        $this->assertSame('DEMO15', $coupon->code);
        $this->assertSame(3000, $coupon->minimum_subtotal_minor);
        Livewire::test(CreateCoupon::class)->fillForm(['code' => 'demo15', 'percentage' => 101, 'minimum_subtotal_minor' => '-1.00'])->call('create')->assertHasFormErrors(['code', 'percentage', 'minimum_subtotal_minor']);
        Livewire::test(EditCoupon::class, ['record' => $coupon->id])->fillForm(['is_active' => false])->call('save')->assertHasNoFormErrors();
        $this->assertFalse($coupon->fresh()->is_active);
        $this->actingAs(User::factory()->create())->get('/admin/coupons')->assertForbidden();
        Livewire::test(EditCoupon::class, ['record' => $coupon->id])->assertForbidden();
        Livewire::test(RedemptionsRelationManager::class, ['ownerRecord' => $coupon, 'pageClass' => EditCoupon::class])->assertForbidden();
    }

    public function test_database_rejects_invalid_percentages_and_redemption_ownership(): void
    {
        foreach ([0, 101] as $percentage) {
            try {
                DB::transaction(fn () => Coupon::factory()->create(['percentage' => $percentage]));
                $this->fail('Invalid percentage saved.');
            } catch (QueryException) {
                $this->assertDatabaseCount('coupons', 0);
            }
        }
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $coupon = Coupon::factory()->create();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $other = User::factory()->create();
        $this->expectException(QueryException::class);
        DB::transaction(fn () => CouponRedemption::create(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'user_id' => $other->id, 'discount_minor' => 490]));
    }

    public function test_demo_coupon_seed_is_repeatable_without_resetting_admin_changes(): void
    {
        $this->seed(DemoCouponSeeder::class);
        Coupon::first()->update(['is_active' => false, 'percentage' => 20]);
        $this->seed(DemoCouponSeeder::class);
        $this->assertDatabaseCount('coupons', 1);
        $this->assertFalse(Coupon::first()->is_active);
        $this->assertSame(20, Coupon::first()->percentage);
    }

    public function test_coupon_endpoints_require_an_account_and_a_nonempty_cart(): void
    {
        $this->post(route('checkout.coupon.store'), ['code' => 'NEXT10'])->assertRedirect(route('login'));
        $this->delete(route('checkout.coupon.destroy'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->post(route('checkout.coupon.store'), ['code' => 'NEXT10'])->assertSessionHasErrors('code');
    }

    public function test_rollback_refuses_to_discard_discounted_history(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->quotedCheckout();
        app(PlaceOrder::class)->execute($user, $input, $context);
        $migration = require database_path('migrations/2026_10_16_224657_add_wishlists_and_percentage_coupons.php');
        try {
            $migration->down();
            $this->fail('Discounted history was discarded by rollback.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('Roll forward or restore', $error->getMessage());
            $this->assertDatabaseCount('coupon_redemptions', 1);
            $this->assertDatabaseCount('orders', 1);
        }
    }
}
