<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_empty_cart_does_not_create_a_guest_record(): void
    {
        $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->component('Cart')->has('cart.items', 0)->where('cart.subtotal_minor', 0)->where('cartQuantity', 0));
        $this->assertDatabaseCount('carts', 0);
    }

    public function test_guest_cart_persists_combines_duplicates_and_uses_current_server_prices(): void
    {
        $variant = ProductVariant::factory()->create(['price_minor' => 950, 'stock_quantity' => 10]);
        $this->from(route('products.show', $variant->product))->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2, 'price_minor' => 1, 'subtotal_minor' => 1])->assertSessionHasNoErrors()->assertSessionHas('guest_cart_token');
        $token = session('guest_cart_token');
        $this->assertDatabaseHas('carts', ['guest_token' => hash('sha256', $token), 'user_id' => null]);
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('cart_items', 1);
        $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->where('cart.quantity', 3)->where('cart.subtotal_minor', 2850)->where('cart.items.0.price_minor', 950)->where('cartQuantity', 3));
        $variant->update(['price_minor' => 1000]);
        $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->where('cart.subtotal_minor', 3000));
        $this->assertSame(10, $variant->fresh()->stock_quantity);
    }

    public function test_mini_cart_lines_load_only_on_partial_request(): void
    {
        $variant = ProductVariant::factory()->create(['price_minor' => 1200, 'stock_quantity' => 5]);
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->missing('miniCart')->where('cartQuantity', 2));
        $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->reloadOnly('miniCart', fn (Assert $reload) => $reload
            ->where('miniCart.quantity', 2)->where('miniCart.subtotal_minor', 2400)->where('miniCart.items.0.variant_id', $variant->id)));
    }

    public function test_guest_cart_survives_session_expiry_using_its_encrypted_http_only_cookie(): void
    {
        $variant = ProductVariant::factory()->create();
        $response = $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $response->assertCookie('tabletop_cart');
        $cookie = $response->getCookie('tabletop_cart');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->flushSession();
        $this->withCookie('tabletop_cart', $cookie->getValue())->get(route('cart.index'))
            ->assertInertia(fn (Assert $page) => $page->where('cart.quantity', 2));
    }

    public function test_quantity_updates_and_removal_are_persistent(): void
    {
        $variant = ProductVariant::factory()->create();
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1]);
        $item = CartItem::first();
        $this->patch(route('cart.update', $item), ['quantity' => 4])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 4]);
        $this->delete(route('cart.destroy', $item))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_invalid_quantities_and_missing_variants_are_rejected(): void
    {
        $variant = ProductVariant::factory()->create();
        foreach ([0, -1, 100, 1.5, 'bad'] as $quantity) {
            $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => $quantity])->assertSessionHasErrors('quantity');
        }
        $this->post(route('cart.store'), ['variant_id' => 99999, 'quantity' => 1])->assertSessionHasErrors('variant_id');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_unpublished_inactive_out_of_stock_and_excess_quantity_are_rejected_atomically(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2])->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 2]);
        $variant->update(['stock_quantity' => 0]);
        $this->patch(route('cart.update', CartItem::first()), ['quantity' => 1])->assertSessionHasErrors('quantity');
        $variant->update(['stock_quantity' => 3, 'is_active' => false]);
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1])->assertSessionHasErrors('quantity');
        $variant->update(['is_active' => true]);
        $variant->product->update(['is_published' => false]);
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1])->assertSessionHasErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 2]);
    }

    public function test_changed_stock_and_unavailable_products_remain_visible_for_removal(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 8]);
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 5]);
        $variant->update(['stock_quantity' => 2]);
        $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->where('cart.has_issues', true)->where('cart.items.0.max_quantity', 2)->where('cart.items.0.issue', 'Only 2 are available. Reduce the quantity.'));
        $variant->update(['is_active' => false]);
        $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->where('cart.items.0.product_url', null)->where('cart.items.0.issue', 'This item is no longer available.'));
        $this->delete(route('cart.destroy', CartItem::first()))->assertSessionHasNoErrors();
    }

    public function test_customer_cannot_read_or_modify_another_cart(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $cart = Cart::factory()->for($owner)->create();
        $item = CartItem::factory()->for($cart)->create();
        $this->actingAs($other)->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->has('cart.items', 0));
        $this->patch(route('cart.update', $item), ['quantity' => 3])->assertForbidden();
        $this->delete(route('cart.destroy', $item))->assertForbidden();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 1]);
    }

    public function test_guest_cannot_modify_a_foreign_guest_or_account_line(): void
    {
        $guest = Cart::factory()->guest(str_repeat('a', 64))->create();
        $guestItem = CartItem::factory()->for($guest)->create();
        $accountItem = CartItem::factory()->create();
        $this->withSession(['guest_cart_token' => str_repeat('b', 64)])->patch(route('cart.update', $guestItem), ['quantity' => 2])->assertForbidden();
        $this->delete(route('cart.destroy', $guestItem))->assertForbidden();
        $this->withSession(['guest_cart_token' => str_repeat('a', 64)])->delete(route('cart.destroy', $accountItem))->assertForbidden();
    }
}
