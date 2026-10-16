<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_wishlist_operations_require_an_account(): void
    {
        $variant = ProductVariant::factory()->create();
        $this->get(route('wishlist.index'))->assertRedirect(route('login'));
        $this->post(route('wishlist.store'), ['variant_id' => $variant->id])->assertRedirect(route('login'));
        $this->delete(route('wishlist.destroy', $variant))->assertRedirect(route('login'));
        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_saving_is_unique_per_account_and_ignores_a_forged_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $variant = ProductVariant::factory()->create();
        $this->actingAs($user);
        for ($i = 0; $i < 2; $i++) {
            $this->from(route('products.show', $variant->product))->post(route('wishlist.store'), ['variant_id' => $variant->id, 'user_id' => $other->id])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('wishlist_items', 1);
        $this->assertDatabaseHas('wishlist_items', ['user_id' => $user->id, 'product_variant_id' => $variant->id]);
        $this->actingAs($other)->post(route('wishlist.store'), ['variant_id' => $variant->id])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('wishlist_items', 2);
    }

    public function test_saved_options_use_current_prices_stock_and_the_selected_variant_url(): void
    {
        $item = WishlistItem::factory()->create();
        $item->variant->update(['price_minor' => 3590, 'stock_quantity' => 0]);
        $this->actingAs($item->user)->get(route('wishlist.index'))->assertInertia(fn (Assert $page) => $page->component('Wishlist')->has('items.data', 1)->where('items.data.0.price_minor', 3590)->where('items.data.0.availability', 'Out of stock')->where('items.data.0.in_stock', false)->where('items.data.0.product_url', route('products.show', ['product' => $item->variant->product, 'variant' => $item->variant->id], absolute: false))->where('wishlistVariantIds.0', $item->variant->id));
        $this->post(route('cart.store'), ['variant_id' => $item->variant->id, 'quantity' => 1])->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('wishlist_items', 1);
    }

    public function test_unpublished_or_inactive_options_cannot_be_newly_saved_but_old_saves_can_be_removed(): void
    {
        $item = WishlistItem::factory()->create();
        $item->variant->product->update(['is_published' => false]);
        $this->actingAs($item->user)->get(route('wishlist.index'))->assertInertia(fn (Assert $page) => $page->where('items.data.0.product_url', null)->where('items.data.0.availability', 'No longer available'));
        $this->post(route('wishlist.store'), ['variant_id' => $item->variant->id])->assertSessionHasErrors('variant_id');
        $inactive = ProductVariant::factory()->create(['is_active' => false]);
        $this->post(route('wishlist.store'), ['variant_id' => $inactive->id])->assertSessionHasErrors('variant_id');
        $this->delete(route('wishlist.destroy', $item->variant))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_another_account_cannot_see_or_remove_saved_options(): void
    {
        $item = WishlistItem::factory()->create();
        $other = User::factory()->create();
        $this->assertFalse(Gate::forUser($other)->allows('delete', $item));
        $this->actingAs($other)->get(route('wishlist.index'))->assertInertia(fn (Assert $page) => $page->has('items.data', 0)->has('wishlistVariantIds', 0));
        $this->delete(route('wishlist.destroy', $item->variant))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('wishlist_items', 1);
    }

    public function test_out_of_stock_options_can_be_saved_and_adding_available_items_does_not_remove_the_save(): void
    {
        $user = User::factory()->create();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 0]);
        $this->actingAs($user)->post(route('wishlist.store'), ['variant_id' => $variant->id])->assertSessionHasNoErrors();
        $variant->update(['stock_quantity' => 3]);
        $this->post(route('cart.store'), ['variant_id' => $variant->id, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('wishlist_items', 1);
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 1]);
        $this->assertSame(3, $variant->fresh()->stock_quantity);
    }

    public function test_wishlist_is_paginated_and_database_enforces_the_owner_variant_unique_pair(): void
    {
        $user = User::factory()->create();
        WishlistItem::factory()->count(13)->for($user)->create();
        $this->actingAs($user)->get(route('wishlist.index'))->assertInertia(fn (Assert $page) => $page->has('items.data', 12)->where('items.total', 13));
        $this->get(route('wishlist.index', ['page' => 2]))->assertInertia(fn (Assert $page) => $page->has('items.data', 1));
        $item = WishlistItem::first();
        $this->expectException(QueryException::class);
        DB::transaction(fn () => WishlistItem::create(['user_id' => $user->id, 'product_variant_id' => $item->product_variant_id]));
    }
}
