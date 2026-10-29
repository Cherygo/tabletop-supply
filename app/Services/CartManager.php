<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartManager
{
    public const MAX_QUANTITY = 99;

    public const SESSION_KEY = 'guest_cart_token';

    public const COOKIE_NAME = 'tabletop_cart';

    public function current(Request $request, bool $create = false): ?Cart
    {
        if ($request->user()) {
            return $create ? Cart::firstOrCreate(['user_id' => $request->user()->id]) : Cart::where('user_id', $request->user()->id)->first();
        }
        $token = $this->guestToken($request);
        if (! $token && $create) {
            $token = Str::random(64);
            $request->session()->put(self::SESSION_KEY, $token);
            Cookie::queue(cookie(self::COOKIE_NAME, $token, 60 * 24 * 30, '/', null, $request->isSecure(), true, false, 'lax'));
        }
        if (! $token) {
            return null;
        }
        $owner = ['guest_token' => hash('sha256', $token)];

        return $create ? Cart::firstOrCreate($owner) : Cart::where($owner)->first();
    }

    public function guestToken(Request $request): ?string
    {
        $token = $request->session()->get(self::SESSION_KEY) ?? $request->cookie(self::COOKIE_NAME);

        return is_string($token) && strlen($token) === 64 ? $token : null;
    }

    public function add(Cart $cart, int $variantId, int $quantity): void
    {
        $this->addMany($cart, [$variantId => $quantity]);
    }

    public function addMany(Cart $cart, array $quantities): void
    {
        DB::transaction(function () use ($cart, $quantities): void {
            $locked = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $variants = ProductVariant::with('product')->whereIn('id', array_keys($quantities))->orderBy('id')->sharedLock()->get()->keyBy('id');
            $lines = $locked->items()->whereIn('product_variant_id', array_keys($quantities))->get()->keyBy('product_variant_id');
            $totals = [];
            foreach ($quantities as $variantId => $quantity) {
                $variant = $variants->get($variantId);
                if (! $variant) {
                    throw ValidationException::withMessages(['variant_id' => 'This variant is no longer available.']);
                }
                $totals[$variantId] = ($lines->get($variantId)?->quantity ?? 0) + $quantity;
                $this->validateSelection($variant, $totals[$variantId]);
            }
            foreach ($totals as $variantId => $totalQuantity) {
                $this->setLineQuantity($locked, $lines->get($variantId), $variantId, $totalQuantity);
            }
        }, 3);
    }

    public function update(CartItem $item, int $quantity): void
    {
        DB::transaction(function () use ($item, $quantity): void {
            Cart::whereKey($item->cart_id)->lockForUpdate()->firstOrFail();
            $current = CartItem::with('variant.product')->findOrFail($item->id);
            $this->validateSelection($current->variant, $quantity);
            $current->update(['quantity' => $quantity]);
        }, 3);
    }

    public function remove(CartItem $item): void
    {
        DB::transaction(function () use ($item): void {
            Cart::whereKey($item->cart_id)->lockForUpdate()->firstOrFail();
            CartItem::whereKey($item->id)->delete();
        }, 3);
    }

    /** Callers hold the parent cart lock, so the preloaded line is current. */
    private function setLineQuantity(Cart $cart, ?CartItem $line, int $variantId, int $quantity): void
    {
        $line ? $line->update(['quantity' => $quantity]) : $cart->items()->create(['product_variant_id' => $variantId, 'quantity' => $quantity]);
    }

    private function validateSelection(ProductVariant $variant, int $quantity): void
    {
        if (! $variant->is_active || ! $variant->product->is_published) {
            throw ValidationException::withMessages(['quantity' => $variant->product->name.' is no longer available. Your cart has not changed.']);
        }
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw ValidationException::withMessages(['quantity' => 'Choose a quantity between 1 and 99.']);
        }
        if ($quantity > $variant->stock_quantity) {
            throw ValidationException::withMessages(['quantity' => $variant->stock_quantity === 0 ? $variant->product->name.' · '.$variant->name.' is out of stock.' : $variant->product->name.' · '.$variant->name.': only '.$variant->stock_quantity.($variant->stock_quantity === 1 ? ' is' : ' are').' available. Your cart has not changed.']);
        }
    }

    public function mergeGuest(Request $request, User $user): bool
    {
        $token = $this->guestToken($request);
        if (! $token) {
            return false;
        }
        $guest = Cart::where('guest_token', hash('sha256', $token))->first();
        if (! $guest) {
            $request->session()->forget(self::SESSION_KEY);
            Cookie::queue(Cookie::forget(self::COOKIE_NAME));

            return false;
        }
        $account = Cart::firstOrCreate(['user_id' => $user->id]);
        $adjusted = DB::transaction(function () use ($guest, $account): bool {
            // All writers lock the parent cart; two-cart merges lock by stable ID order.
            $locked = Cart::whereIn('id', [$guest->id, $account->id])->orderBy('id')->lockForUpdate()->get();
            if (! $locked->contains('id', $guest->id)) {
                return false;
            }
            $adjusted = false;
            $lines = $account->items()->get()->keyBy('product_variant_id');
            foreach ($guest->items()->with('variant.product')->get() as $line) {
                $existing = $lines->get($line->product_variant_id);
                $requested = ($existing?->quantity ?? 0) + $line->quantity;
                $quantity = min($requested, self::MAX_QUANTITY);
                $variant = $line->variant;
                if ($variant->is_active && $variant->product->is_published && $variant->stock_quantity > 0) {
                    $quantity = min($quantity, $variant->stock_quantity);
                }
                $adjusted = $adjusted || $quantity !== $requested;
                $this->setLineQuantity($account, $existing, $line->product_variant_id, $quantity);
            }
            $guest->delete();

            return $adjusted;
        }, 3);
        $request->session()->forget(self::SESSION_KEY);
        Cookie::queue(Cookie::forget(self::COOKIE_NAME));

        return $adjusted;
    }
}
