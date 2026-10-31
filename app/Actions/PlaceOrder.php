<?php

namespace App\Actions;

use App\Models\Cart;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CouponQuote;
use App\Services\StoreMail;
use App\Support\CartData;
use App\Support\CheckoutData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public function execute(User $user, array $input, ?array $context): Order
    {
        return DB::transaction(function () use ($user, $input, $context): Order {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $existing = Order::where('user_id', $user->id)->where('checkout_key', $input['checkout_key'])->first();
            if ($existing) {
                return $existing;
            }
            if (! $context || ! hash_equals($context['key'], $input['checkout_key'])) {
                throw ValidationException::withMessages(['cart' => 'Your checkout expired. Reload checkout and try again.']);
            }
            $cart = Cart::where('user_id', $user->id)->lockForUpdate()->first();
            $items = $cart?->items()->reorder('product_variant_id')->get();
            if (! $items || $items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty. Add an accessory before checking out.']);
            }
            $variantIds = $items->pluck('product_variant_id');
            $variants = ProductVariant::whereIn('id', $variantIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $products = Product::with('images')->whereIn('id', $variants->pluck('product_id'))->orderBy('id')->sharedLock()->get()->keyBy('id');
            foreach ($items as $item) {
                $variant = $variants[$item->product_variant_id];
                $item->setRelation('variant', $variant->setRelation('product', $products[$variant->product_id]));
                if (! $variant->is_active || ! $products[$variant->product_id]->is_published || $variant->stock_quantity < $item->quantity) {
                    throw ValidationException::withMessages(['cart' => $products[$variant->product_id]->name.' is unavailable in that quantity. Return to your cart to update or remove it.']);
                }
            }
            $subtotal = $items->sum(fn ($item) => $variants[$item->product_variant_id]->price_minor * $item->quantity);
            $coupon = app(CouponQuote::class)->forCode($context['coupon_code'] ?? null, $subtotal, lock: true);
            if (! hash_equals($context['fingerprint'], CheckoutData::fingerprint(CartData::fromItems($items), $coupon))) {
                throw ValidationException::withMessages(['cart' => 'Your cart or prices changed. Review the updated totals and try again.']);
            }
            if (($input['payment_outcome'] ?? 'approve') === 'decline') {
                throw ValidationException::withMessages(['payment_outcome' => 'Demo payment declined. Your cart and stock are unchanged. Choose approval to try again.']);
            }
            $discount = $coupon['discount_minor'] ?? 0;
            $shipping = (int) config('store.shipping_minor');
            $address = collect($input)->only(['full_name', 'phone', 'address_line_1', 'address_line_2', 'city', 'postal_code', 'country'])->all();
            $order = Order::create([
                'user_id' => $user->id, 'number' => 'TS-'.Str::upper(Str::random(12)), 'checkout_key' => $input['checkout_key'], 'status' => 'placed',
                'currency' => config('store.currency'), 'subtotal_minor' => $subtotal, 'shipping_minor' => $shipping, 'discount_minor' => $discount, 'coupon_code' => $coupon['code'] ?? null, 'coupon_percentage' => $coupon['percentage'] ?? null, 'total_minor' => $subtotal - $discount + $shipping,
                'contact_email' => $input['email'], 'address_snapshot' => $address,
            ]);
            if ($coupon) {
                CouponRedemption::create(['coupon_id' => $coupon['id'], 'user_id' => $user->id, 'order_id' => $order->id, 'discount_minor' => $discount]);
            }
            foreach ($items as $item) {
                $variant = $variants[$item->product_variant_id];
                $product = $products[$variant->product_id];
                $image = $product->images->first();
                $order->items()->create([
                    'product_variant_id' => $variant->id, 'product_name' => $product->name, 'variant_name' => $variant->name, 'sku' => $variant->sku,
                    'options' => $variant->options, 'image_path' => $image?->path, 'image_disk' => $image?->disk ?? 'catalogue',
                    'unit_price_minor' => $variant->price_minor, 'quantity' => $item->quantity, 'total_minor' => $variant->price_minor * $item->quantity,
                ]);
                $before = $variant->stock_quantity;
                $variant->update(['stock_quantity' => $before - $item->quantity]);
                StockMovement::create(['order_id' => $order->id, 'product_variant_id' => $variant->id, 'reason' => 'checkout', 'quantity_delta' => -$item->quantity, 'stock_before' => $before, 'stock_after' => $variant->stock_quantity]);
            }
            $cart->items()->delete();
            app(StoreMail::class)->orderPlaced($order);

            return $order;
        }, 3);
    }
}
