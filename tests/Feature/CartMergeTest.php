<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CartMergeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_login_merges_duplicate_and_distinct_variants_once(): void
    {
        $user = User::factory()->create(['password' => 'tabletop-demo123']);
        $account = Cart::factory()->for($user)->create();
        $guest = Cart::factory()->guest(str_repeat('g', 64))->create();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 20]);
        $other = ProductVariant::factory()->create();
        CartItem::factory()->for($account)->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        CartItem::factory()->for($guest)->create(['product_variant_id' => $variant->id, 'quantity' => 3]);
        CartItem::factory()->for($guest)->create(['product_variant_id' => $other->id, 'quantity' => 1]);
        $this->withSession(['guest_cart_token' => str_repeat('g', 64)])->post(route('login.store'), ['email' => $user->email, 'password' => 'tabletop-demo123'])->assertRedirect(route('cart.index'))->assertSessionMissing('guest_cart_token');
        $this->assertDatabaseMissing('carts', ['id' => $guest->id]);
        $this->assertDatabaseCount('cart_items', 2);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $account->id, 'product_variant_id' => $variant->id, 'quantity' => 5]);
        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'tabletop-demo123'])->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('cart_items', ['cart_id' => $account->id, 'product_variant_id' => $variant->id, 'quantity' => 5]);
    }

    public function test_merge_caps_available_stock_but_preserves_unavailable_lines(): void
    {
        $user = User::factory()->create(['password' => 'tabletop-demo123']);
        $account = Cart::factory()->for($user)->create();
        $guest = Cart::factory()->guest(str_repeat('g', 64))->create();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 4]);
        $unavailable = ProductVariant::factory()->create(['stock_quantity' => 0]);
        CartItem::factory()->for($account)->create(['product_variant_id' => $variant->id, 'quantity' => 3]);
        CartItem::factory()->for($guest)->create(['product_variant_id' => $variant->id, 'quantity' => 3]);
        CartItem::factory()->for($guest)->create(['product_variant_id' => $unavailable->id, 'quantity' => 2]);
        $this->withSession(['guest_cart_token' => str_repeat('g', 64)])->post(route('login.store'), ['email' => $user->email, 'password' => 'tabletop-demo123'])->assertSessionHas('status', fn ($value) => str_contains($value, 'adjusted'));
        $this->assertDatabaseHas('cart_items', ['cart_id' => $account->id, 'product_variant_id' => $variant->id, 'quantity' => 4]);
        $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->has('cart.items', 2)->where('cart.has_issues', true));
        $this->assertSame(4, $variant->fresh()->stock_quantity);
    }

    public function test_registration_merges_guest_cart_and_logout_does_not_expose_account_cart(): void
    {
        $variant = ProductVariant::factory()->create();
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $this->post(route('register.store'), ['name' => 'Demo', 'email' => 'demo@example.test', 'password' => 'tabletop-demo123', 'password_confirmation' => 'tabletop-demo123'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('carts', 1);
        $this->assertSame(User::first()->id, Cart::first()->user_id);
        $this->post(route('logout'));
        $this->get(route('cart.index'))->assertInertia(fn (Assert $page) => $page->has('cart.items', 0)->where('cartQuantity', 0));
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_failed_login_leaves_guest_cart_unchanged(): void
    {
        $variant = ProductVariant::factory()->create();
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 2]);
        $cart = Cart::first();
        $this->post(route('login.store'), ['email' => 'missing@example.test', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->assertDatabaseHas('carts', ['id' => $cart->id]);
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'quantity' => 2]);
        $this->assertGuest();
    }
}
