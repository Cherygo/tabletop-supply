<?php

namespace App\Support;

class CheckoutData
{
    public static function fingerprint(array $cart, ?array $coupon = null): string
    {
        $lines = collect($cart['items'])->sortBy('variant_id')->map(fn (array $item): array => [$item['variant_id'], $item['quantity'], $item['price_minor'], $item['product_url'] !== null])->values()->all();

        return hash('sha256', json_encode([$lines, config('store.currency'), config('store.delivery_country'), config('store.shipping_minor'), $coupon], JSON_THROW_ON_ERROR));
    }
}
