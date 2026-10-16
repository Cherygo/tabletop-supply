<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\CartData;
use App\Support\CheckoutData;
use Database\Seeders\CatalogueSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function kit(): array
    {
        $kit = Product::factory()->create(['name' => 'Game Night Kit']);
        $selections = [];
        $variants = [];
        for ($index = 0; $index < 3; $index++) {
            $component = Product::factory()->create();
            $variant = ProductVariant::factory()->for($component)->create(['price_minor' => 1000 + $index * 100, 'stock_quantity' => 10]);
            $slot = $kit->kitSlots()->create(['component_product_id' => $component->id, 'name' => 'Slot '.$index, 'quantity' => 1, 'position' => $index]);
            $slot->variants()->attach($variant->id, ['component_product_id' => $component->id]);
            $selections[$slot->id] = $variant->id;
            $variants[] = $variant;
        }

        return [$kit, $selections, $variants];
    }

    public function test_seeded_kit_is_searchable_filterable_and_prices_its_real_components(): void
    {
        $this->seed(CatalogueSeeder::class);
        $this->get(route('catalogue.index', ['category' => 'kits', 'min_price' => '94.00', 'max_price' => '94.00', 'sort' => 'price-asc']))->assertInertia(fn (Assert $page) => $page->has('products.data', 1)->where('products.data.0.name', 'Game Night Kit')->where('products.data.0.price_minor', 9400)->where('products.data.0.in_stock', true)->has('products.data.0.kit_slots', 3)->has('products.data.0.kit_slots.0.variants', 2));
        $this->get(route('catalogue.index', ['q' => 'Game Night Kit']))->assertInertia(fn (Assert $page) => $page->has('products.data', 1));
        $kit = Product::where('slug', 'game-night-kit')->firstOrFail();
        $this->get(route('products.show', $kit))->assertInertia(fn (Assert $page) => $page->component('Kit')->has('slots', 3)->where('slots.0.product_name', 'Aether Dice Set')->where('slots.1.product_name', 'Walnut Dice Tray')->where('slots.2.product_name', 'Lunar Playmat'));
    }

    public function test_detail_preserves_selected_options_and_rejects_foreign_options(): void
    {
        [$kit, $selections, $variants] = $this->kit();
        $this->get(route('products.show', ['product' => $kit, 'slots' => $selections]))->assertInertia(fn (Assert $page) => $page->component('Kit')->where('selectedSlots.'.array_key_first($selections), (string) $variants[0]->id));
        $this->get(route('products.show', ['product' => $kit, 'slots' => [array_key_first($selections) => $variants[1]->id]]))->assertNotFound();
        $this->get(route('products.show', ['product' => $kit, 'slots' => 'bad']))->assertNotFound();
    }

    public function test_guest_adds_kit_as_ordinary_lines_without_reserving_stock(): void
    {
        [$kit, $selections, $variants] = $this->kit();
        $this->from(route('products.show', $kit))->post(route('kits.store', $kit), ['selections' => $selections, 'price_minor' => 1])->assertRedirect(route('products.show', $kit))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('cart_items', 3);
        $this->assertSame(3300, CartData::from(Cart::firstOrFail())['subtotal_minor']);
        foreach ($variants as $variant) {
            $this->assertSame(10, $variant->fresh()->stock_quantity);
            $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 1]);
        }
    }

    public function test_ineligible_missing_and_extra_slots_cannot_partially_change_an_account_cart(): void
    {
        [$kit, $selections, $variants] = $this->kit();
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variants[0]->id, 'quantity' => 2]);
        $this->actingAs($user);
        $foreign = $selections;
        $foreign[array_key_first($foreign)] = $variants[1]->id;
        $this->post(route('kits.store', $kit), ['selections' => $foreign])->assertSessionHasErrors('selections.'.array_key_first($foreign));
        $missing = $selections;
        array_pop($missing);
        $this->post(route('kits.store', $kit), ['selections' => $missing])->assertSessionHasErrors('selections');
        $this->post(route('kits.store', $kit), ['selections' => $selections + [99999 => $variants[0]->id]])->assertSessionHasErrors('selections');
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(2, $cart->items()->first()->quantity);
    }

    public function test_unavailable_last_slot_leaves_existing_lines_unchanged(): void
    {
        [$kit, $selections, $variants] = $this->kit();
        $variants[2]->update(['stock_quantity' => 0]);
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variants[0]->id, 'quantity' => 2]);
        $this->actingAs($user)->post(route('kits.store', $kit), ['selections' => $selections])->assertSessionHasErrors('quantity');
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(2, $cart->items()->first()->quantity);
        $this->get(route('catalogue.index', ['q' => 'Game Night Kit']))->assertInertia(fn (Assert $page) => $page->where('products.data.0.in_stock', false));
    }

    public function test_existing_quantity_limits_are_checked_before_any_kit_line_is_added(): void
    {
        [$kit, $selections, $variants] = $this->kit();
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variants[2]->id, 'quantity' => 10]);
        $this->actingAs($user)->post(route('kits.store', $kit), ['selections' => $selections])->assertSessionHasErrors('quantity');
        $this->assertSame(1, $cart->items()->count());
        $this->assertSame(10, $cart->items()->sum('quantity'));
    }

    public function test_inactive_unpublished_and_ineligible_variants_are_rejected(): void
    {
        [$kit, $selections, $variants] = $this->kit();
        $variants[2]->update(['is_active' => false]);
        $this->post(route('kits.store', $kit), ['selections' => $selections])->assertSessionHasErrors('quantity');
        $variants[2]->update(['is_active' => true]);
        $variants[2]->product->update(['is_published' => false]);
        $this->post(route('kits.store', $kit), ['selections' => $selections])->assertSessionHasErrors('quantity');
        $variants[2]->product->update(['is_published' => true]);
        $other = ProductVariant::factory()->for($variants[2]->product)->create(['name' => 'Not eligible']);
        $selections[array_key_last($selections)] = $other->id;
        $this->post(route('kits.store', $kit), ['selections' => $selections])->assertSessionHasErrors('selections.'.array_key_last($selections));
        $this->assertDatabaseCount('cart_items', 0);
        $kit->update(['is_published' => false]);
        $this->get(route('products.show', $kit))->assertNotFound();
        $this->post(route('kits.store', $kit), ['selections' => $selections])->assertNotFound();
    }

    public function test_kit_components_merge_and_complete_checkout_at_current_server_prices(): void
    {
        [$kit, $selections, $variants] = $this->kit();
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variants[0]->id, 'quantity' => 1]);
        $variants[1]->update(['price_minor' => 1800]);
        $this->actingAs($user)->post(route('kits.store', $kit), ['selections' => $selections])->assertSessionHasNoErrors();
        $this->assertSame(3, $cart->items()->count());
        $this->assertSame(4, $cart->items()->sum('quantity'));
        $key = (string) Str::uuid();
        $context = ['key' => $key, 'fingerprint' => CheckoutData::fingerprint(CartData::from($cart))];
        $payload = ['checkout_key' => $key, 'email' => $user->email, 'full_name' => 'Alex Example', 'address_line_1' => '12 Demo Street', 'city' => 'Sofia', 'postal_code' => '1000', 'country' => 'BG', 'demo_acknowledged' => true];
        $this->withSession(['checkout_context' => $context])->post(route('checkout.store'), $payload)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertSame(5000, $order->subtotal_minor);
        $this->assertSame(3, $order->items()->count());
        $this->assertSame(8, $variants[0]->fresh()->stock_quantity);
        $this->assertSame(9, $variants[1]->fresh()->stock_quantity);
        $this->assertSame(0, $cart->items()->count());
    }

    public function test_database_rejects_an_eligible_variant_from_the_wrong_component_product(): void
    {
        [$kit, $selections, $variants] = $this->kit();
        $slot = $kit->kitSlots()->firstOrFail();
        $this->expectException(QueryException::class);
        DB::table('kit_slot_variants')->insert(['kit_slot_id' => $slot->id, 'product_variant_id' => $variants[1]->id, 'component_product_id' => $slot->component_product_id]);
    }
}
