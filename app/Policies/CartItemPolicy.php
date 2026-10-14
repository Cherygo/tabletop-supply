<?php

namespace App\Policies;

use App\Models\CartItem;
use App\Models\User;
use App\Services\CartManager;
use Illuminate\Http\Request;

class CartItemPolicy
{
    public function __construct(private Request $request, private CartManager $carts) {}

    public function update(?User $user, CartItem $item): bool
    {
        $cart = $item->cart;
        if ($user) {
            return $cart->user_id === $user->id;
        }
        $token = $this->carts->guestToken($this->request);

        return $cart->user_id === null && $token !== null && hash_equals($cart->guest_token, hash('sha256', $token));
    }

    public function delete(?User $user, CartItem $item): bool
    {
        return $this->update($user, $item);
    }
}
