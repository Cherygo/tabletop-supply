<?php

namespace Tests\Support;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\CartData;
use App\Support\CheckoutData;
use Illuminate\Support\Str;

trait CheckoutFixture
{
    private function checkoutFixture(int $quantity = 2, int $stock = 10): array
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->for($user)->create();
        $variant = ProductVariant::factory()->create(['stock_quantity' => $stock, 'price_minor' => 2450]);
        CartItem::factory()->for($cart)->create(['product_variant_id' => $variant->id, 'quantity' => $quantity]);
        $input = ['checkout_key' => (string) Str::uuid(), 'email' => 'alex@example.test', 'full_name' => 'Alex Example', 'phone' => null, 'address_line_1' => '12 Demo Street', 'address_line_2' => 'Apartment 3', 'city' => 'Sofia', 'postal_code' => '1000', 'country' => 'BG', 'payment_outcome' => 'approve', 'demo_acknowledged' => true];
        $context = ['key' => $input['checkout_key'], 'fingerprint' => CheckoutData::fingerprint(CartData::from($cart))];

        return [$user, $cart, $variant, $input, $context];
    }
}
