<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Http\Requests\CheckoutRequest;
use App\Services\CartManager;
use App\Support\CartData;
use App\Support\CheckoutData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function create(Request $request, CartManager $carts): Response|RedirectResponse
    {
        $cart = CartData::from($carts->current($request));
        if ($cart['quantity'] === 0) {
            return to_route('cart.index');
        }
        $fingerprint = CheckoutData::fingerprint($cart);
        $context = $request->session()->get('checkout_context');
        if (! $context || $context['fingerprint'] !== $fingerprint) {
            $context = ['key' => (string) Str::uuid(), 'fingerprint' => $fingerprint];
            $request->session()->put('checkout_context', $context);
        }

        return Inertia::render('Checkout', ['cart' => $cart, 'checkoutKey' => $context['key'], 'shippingMinor' => (int) config('store.shipping_minor'), 'deliveryCountry' => config('store.delivery_country'), 'deliveryCountryName' => config('store.delivery_country_name')]);
    }

    public function store(CheckoutRequest $request, PlaceOrder $place): RedirectResponse
    {
        $order = $place->execute($request->user(), $request->validated(), $request->session()->get('checkout_context'));
        $request->session()->forget('checkout_context');
        Inertia::clearHistory();

        return to_route('orders.show', $order)->with('status', 'Demo order placed. No payment was taken.');
    }
}
