<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApplyCouponRequest;
use App\Services\CartManager;
use App\Services\CouponQuote;
use App\Support\CartData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutCouponController extends Controller
{
    public function store(ApplyCouponRequest $request, CartManager $carts, CouponQuote $quotes): RedirectResponse
    {
        $cart = CartData::from($carts->current($request));
        if ($cart['quantity'] === 0) {
            throw ValidationException::withMessages(['code' => 'Add an accessory to your cart before applying a coupon.']);
        }
        try {
            $quotes->forCode($request->string('code')->toString(), $cart['subtotal_minor']);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(['code' => $error->errors()['coupon']]);
        }
        $request->session()->put('checkout_coupon', $request->string('code')->toString());
        $request->session()->forget('checkout_context');

        return to_route('checkout.create')->with('status', 'Coupon applied. Review your updated total.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget(['checkout_coupon', 'checkout_context']);

        return to_route('checkout.create')->with('status', 'Coupon removed.');
    }
}
