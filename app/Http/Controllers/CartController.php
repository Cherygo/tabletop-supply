<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Services\CartManager;
use App\Support\CartData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request, CartManager $carts): Response
    {
        return Inertia::render('Cart', ['cart' => CartData::from($carts->current($request)), 'shippingMinor' => (int) config('store.shipping_minor'), 'deliveryCountryName' => config('store.delivery_country_name')]);
    }

    public function store(AddCartItemRequest $request, CartManager $carts): RedirectResponse
    {
        $carts->add($carts->current($request, true), $request->integer('variant_id'), $request->integer('quantity'));

        return back()->with('status', 'Added to your cart.');
    }

    public function update(UpdateCartItemRequest $request, CartItem $cartItem, CartManager $carts): RedirectResponse
    {
        $carts->update($cartItem, $request->integer('quantity'));

        return back()->with('status', 'Cart updated.');
    }

    public function destroy(CartItem $cartItem, CartManager $carts): RedirectResponse
    {
        Gate::authorize('delete', $cartItem);
        $carts->remove($cartItem);

        return back()->with('status', 'Item removed.');
    }
}
