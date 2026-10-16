<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use CheckoutFixture, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_checkout_requires_an_account_and_redirects_empty_carts(): void
    {
        $this->get(route('checkout.create'))->assertRedirect(route('login'));
        $this->post(route('checkout.store'))->assertRedirect(route('login'));
        [$user, $cart] = $this->checkoutFixture();
        $cart->items()->delete();
        $this->actingAs($user)->get(route('checkout.create'))->assertRedirect(route('cart.index'));
    }

    public function test_checkout_shows_bulgaria_shipping_and_retains_the_key_until_the_quote_changes(): void
    {
        [$user, $cart, $variant] = $this->checkoutFixture();
        $this->actingAs($user)->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page->component('Checkout')->where('shippingMinor', 500)->where('deliveryCountry', 'BG')->where('deliveryCountryName', 'Bulgaria')->where('cart.subtotal_minor', 4900));
        $key = session('checkout_context.key');
        $this->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page->where('checkoutKey', $key));
        $variant->update(['price_minor' => 2550]);
        $this->get(route('checkout.create'))->assertInertia(fn (Assert $page) => $page->where('cart.subtotal_minor', 5100));
        $this->assertNotSame($key, session('checkout_context.key'));
    }

    public function test_success_creates_snapshots_and_movements_ignores_client_totals_and_clears_cart(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $response = $this->actingAs($user)->withSession(['checkout_context' => $context])->post(route('checkout.store'), [...$input, 'total_minor' => 1, 'shipping_minor' => 0, 'price_minor' => 1, 'user_id' => 999]);
        $order = Order::firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('orders.show', $order));
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(4900, $order->subtotal_minor);
        $this->assertSame(500, $order->shipping_minor);
        $this->assertSame(5400, $order->total_minor);
        $this->assertSame('BG', $order->address_snapshot['country']);
        $this->assertSame('12 Demo Street', $order->address_snapshot['address_line_1']);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'sku' => $variant->sku, 'unit_price_minor' => 2450, 'quantity' => 2, 'total_minor' => 4900]);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $order->id, 'reason' => 'checkout', 'quantity_delta' => -2, 'stock_before' => 10, 'stock_after' => 8]);
        $this->assertSame(8, $variant->fresh()->stock_quantity);
        $this->assertSame(0, $cart->items()->count());
        $this->assertNull(session('checkout_context'));
    }

    public function test_checkout_without_payment_controls_clears_history_and_returns_an_empty_cart(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        unset($input['payment_outcome']);
        $this->actingAs($user)->withSession(['checkout_context' => $context])->post(route('checkout.store'), $input)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->get(route('orders.show', $order))->assertOk()->assertViewHas('page', fn (array $page) => $page['encryptHistory'] && $page['clearHistory'] && $page['props']['cartQuantity'] === 0);
        $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->where('cart.quantity', 0)->has('cart.items', 0));
        $this->get(route('checkout.create'))->assertRedirect(route('cart.index'));
    }

    public function test_retry_returns_the_same_order_without_consuming_stock_or_a_new_cart(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $this->actingAs($user)->withSession(['checkout_context' => $context])->post(route('checkout.store'), $input)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variant->id]);
        $this->post(route('checkout.store'), $input)->assertRedirect(route('orders.show', $order));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertSame(8, $variant->fresh()->stock_quantity);
        $this->assertSame(1, $cart->items()->count());
    }

    public function test_decline_creates_no_order_and_changes_neither_stock_nor_cart_then_approval_succeeds(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $this->actingAs($user)->withSession(['checkout_context' => $context])->from(route('checkout.create'))->post(route('checkout.store'), [...$input, 'payment_outcome' => 'decline'])->assertSessionHasErrors('payment_outcome');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertSame(2, $cart->items()->sum('quantity'));
        $this->post(route('checkout.store'), $input)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_a_price_change_requires_review_before_it_can_be_purchased(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $variant->update(['price_minor' => 3000]);
        $this->actingAs($user)->withSession(['checkout_context' => $context])->from(route('checkout.create'))->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->get(route('checkout.create'));
        $input['checkout_key'] = session('checkout_context.key');
        $this->post(route('checkout.store'), $input)->assertSessionHasNoErrors();
        $this->assertSame(6500, Order::first()->total_minor);
    }

    public function test_cart_quantity_and_shipping_changes_require_a_new_review(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $cart->items()->update(['quantity' => 3]);
        $this->actingAs($user)->withSession(['checkout_context' => $context])->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $cart->items()->update(['quantity' => 2]);
        config(['store.shipping_minor' => 700]);
        $this->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_missing_or_forged_checkout_keys_are_rejected(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $this->actingAs($user)->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $context['key'] = 'different';
        $this->withSession(['checkout_context' => $context])->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_one_bad_line_rolls_back_every_line(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $other = ProductVariant::factory()->create(['stock_quantity' => 1]);
        CartItem::factory()->for($cart)->create(['product_variant_id' => $other->id, 'quantity' => 2]);
        $this->actingAs($user)->withSession(['checkout_context' => $context])->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertSame(2, $cart->items()->count());
    }

    public function test_inactive_unpublished_and_reduced_stock_cannot_be_purchased(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $this->actingAs($user)->withSession(['checkout_context' => $context]);
        $variant->update(['is_active' => false]);
        $this->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $variant->update(['is_active' => true]);
        $variant->product->update(['is_published' => false]);
        $this->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $variant->product->update(['is_published' => true]);
        $variant->update(['stock_quantity' => 1]);
        $this->post(route('checkout.store'), $input)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_address_region_postal_code_and_demo_acknowledgement_are_validated(): void
    {
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $this->actingAs($user)->withSession(['checkout_context' => $context])->post(route('checkout.store'), [...$input, 'country' => 'US', 'postal_code' => '12345', 'demo_acknowledged' => false, 'email' => 'invalid', 'full_name' => '', 'payment_outcome' => 'real'])->assertSessionHasErrors(['country', 'postal_code', 'demo_acknowledged', 'email', 'full_name', 'payment_outcome']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_key_is_scoped_to_its_customer(): void
    {
        [$first, $cart, $variant, $input, $context] = $this->checkoutFixture();
        $this->actingAs($first)->withSession(['checkout_context' => $context])->post(route('checkout.store'), $input)->assertSessionHasNoErrors();
        [$second, $cart2, $variant2, $input2, $context2] = $this->checkoutFixture();
        $input2['checkout_key'] = $input['checkout_key'];
        $context2['key'] = $input['checkout_key'];
        $this->actingAs($second)->withSession(['checkout_context' => $context2])->post(route('checkout.store'), $input2)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 2);
        $this->assertSame(8, $variant2->fresh()->stock_quantity);
    }
}
