<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WishlistRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_retired_endpoints_are_unavailable_for_guests_and_accounts(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();

        foreach ([false, true] as $signedIn) {
            if ($signedIn) {
                $this->actingAs($user);
            }
            $this->get('/wishlist')->assertNotFound();
            $this->post('/wishlist', ['variant_id' => 1])->assertNotFound();
            $this->delete('/wishlist/1')->assertNotFound();
            $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
                ->missing('wishlistVariantIds')
                ->missing('storeRoutes.wishlist'));
        }
    }

    public function test_forward_migration_removes_saves_without_changing_coupon_history_or_inventory(): void
    {
        $user = User::factory()->create();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 3]);
        $coupon = Coupon::factory()->create(['code' => 'NEXT10', 'percentage' => 10]);
        $order = Order::factory()->for($user)->create([
            'coupon_code' => $coupon->code, 'coupon_percentage' => 10,
            'discount_minor' => 240, 'total_minor' => 2660,
        ]);
        DB::table('coupon_redemptions')->insert([
            'coupon_id' => $coupon->id, 'user_id' => $user->id,
            'order_id' => $order->id, 'discount_minor' => 240,
        ]);
        $before = [];
        foreach (['users', 'product_variants', 'coupons', 'orders', 'coupon_redemptions'] as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }

        $migration = require database_path('migrations/2026_10_16_231324_remove_wishlist_items_table.php');
        $this->assertFalse(Schema::hasTable('wishlist_items'));
        $migration->down();
        DB::table('wishlist_items')->insert(['user_id' => $user->id, 'product_variant_id' => $variant->id]);
        $migration->up();

        $this->assertFalse(Schema::hasTable('wishlist_items'));
        foreach ($before as $table => $rows) {
            $this->assertSame($rows, DB::table($table)->orderBy('id')->get()->toJson(), $table);
        }
    }
}
