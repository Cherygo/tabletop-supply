<?php

namespace App\Actions;

use App\Models\Cart;
use App\Models\Product;
use App\Services\CartManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddKitToCart
{
    public function __construct(private CartManager $carts) {}

    public function execute(Cart $cart, Product $kit, array $selections): void
    {
        DB::transaction(function () use ($cart, $kit, $selections): void {
            Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $kit->refresh();
            abort_unless($kit->is_published, 404);
            $slots = $kit->kitSlots()->with('variants')->sharedLock()->get();
            abort_if($slots->isEmpty(), 404);
            $expected = $slots->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
            $received = collect(array_keys($selections))->map(fn ($id) => (string) $id)->sort()->values()->all();
            if ($expected !== $received) {
                throw ValidationException::withMessages(['selections' => 'Choose one option for every kit item. Your cart has not changed.']);
            }
            $quantities = [];
            foreach ($slots as $slot) {
                $variantId = (int) $selections[$slot->id];
                if (! $slot->variants->contains('id', $variantId)) {
                    throw ValidationException::withMessages(['selections.'.$slot->id => 'Choose an eligible option for '.$slot->name.'. Your cart has not changed.']);
                }
                $quantities[$variantId] = $slot->quantity;
            }
            $this->carts->addMany($cart, $quantities);
        }, 3);
    }
}
