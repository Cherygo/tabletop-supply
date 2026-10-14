<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_a_cart_without_an_owner(): void
    {
        $this->expectException(QueryException::class);
        Cart::create([]);
    }

    public function test_database_rejects_a_cart_with_two_owners(): void
    {
        $this->expectException(QueryException::class);
        Cart::create(['user_id' => User::factory()->create()->id, 'guest_token' => str_repeat('a', 64)]);
    }

    public function test_database_rejects_duplicate_variant_lines(): void
    {
        $item = CartItem::factory()->create();
        $this->expectException(QueryException::class);
        CartItem::create(['cart_id' => $item->cart_id, 'product_variant_id' => $item->product_variant_id, 'quantity' => 1]);
    }

    public function test_database_rejects_zero_quantity(): void
    {
        $this->expectException(QueryException::class);
        CartItem::factory()->create(['quantity' => 0]);
    }

    public function test_database_rejects_quantity_over_the_limit(): void
    {
        $this->expectException(QueryException::class);
        CartItem::factory()->create(['quantity' => 100]);
    }

    public function test_database_rejects_case_insensitive_duplicate_email_even_outside_models(): void
    {
        User::factory()->create(['email' => 'demo@example.test']);
        $this->expectException(QueryException::class);
        DB::table('users')->insert(['name' => 'Other', 'email' => 'DEMO@EXAMPLE.TEST', 'password' => 'irrelevant']);
    }

    public function test_one_account_cart_is_enforced(): void
    {
        $user = User::factory()->create();
        Cart::factory()->for($user)->create();
        $this->expectException(QueryException::class);
        Cart::factory()->for($user)->create();
    }

    public function test_customer_deletion_cascades_cart_and_lines(): void
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        $item = CartItem::factory()->for($cart)->create();
        $user->delete();
        $this->assertDatabaseMissing('carts', ['id' => $cart->id]);
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }
}
