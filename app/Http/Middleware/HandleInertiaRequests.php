<?php

namespace App\Http\Middleware;

use App\Models\RestockSubscription;
use App\Services\CartManager;
use App\Support\CartData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => ['user' => fn () => $request->user()?->only('id', 'name', 'email')],
            'cartQuantity' => fn () => app(CartManager::class)->current($request)?->items()->sum('quantity') ?? 0,
            'miniCart' => Inertia::optional(fn () => CartData::from(app(CartManager::class)->current($request))),
            'restockVariantIds' => fn () => $request->user() ? RestockSubscription::where('user_id', $request->user()->id)->whereNull('cancelled_at')->whereNull('notified_at')->pluck('product_variant_id') : [],
            'flash' => ['status' => fn () => $request->session()->get('status'), 'toast' => fn () => $request->session()->get('toast')],
            'storeRoutes' => [
                'home' => route('home', absolute: false),
                'catalogue' => route('catalogue.index', absolute: false),
                'checkout' => route('checkout.create', absolute: false),
                'applyCoupon' => route('checkout.coupon.store', absolute: false),
                'removeCoupon' => route('checkout.coupon.destroy', absolute: false),
                'placeOrder' => route('checkout.store', absolute: false),
                'orders' => route('orders.index', absolute: false),
                'cart' => route('cart.index', absolute: false),
                'addToCart' => route('cart.store', absolute: false),
                'account' => route('account', absolute: false),
                'login' => route('login', absolute: false),
                'register' => route('register', absolute: false),
                'logout' => route('logout', absolute: false),
                'forgotPassword' => route('password.request', absolute: false),
                'resetPassword' => route('password.store', absolute: false),
            ],
        ];
    }
}
