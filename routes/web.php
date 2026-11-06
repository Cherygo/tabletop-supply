<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutCouponController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KitCartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RestockSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/catalog', CatalogueController::class)->name('catalogue.index');
Route::get('/products/{product:slug}', ProductController::class)->name('products.show');

Route::post('/kits/{product:slug}/cart', KitCartController::class)->middleware('throttle:60,1')->block(10, 10)->name('kits.store');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->middleware('throttle:60,1')->block(10, 10)->name('cart.store');
Route::patch('/cart/items/{cartItem}', [CartController::class, 'update'])->middleware('throttle:60,1')->block(10, 10)->name('cart.update');
Route::delete('/cart/items/{cartItem}', [CartController::class, 'destroy'])->middleware('throttle:60,1')->block(10, 10)->name('cart.destroy');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1,registration')->block(10, 10)->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:30,1')->block(10, 10)->name('login.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.store');
});
Route::get('/restock/unsubscribe/{subscription}', [RestockSubscriptionController::class, 'unsubscribe'])->middleware('signed')->name('restock.unsubscribe');
Route::post('/restock/unsubscribe/{subscription}', [RestockSubscriptionController::class, 'cancelSigned'])->middleware(['signed', 'throttle:30,1'])->name('restock.unsubscribe.store');

Route::middleware('auth')->group(function (): void {
    Route::get('/restock/{variant}', [RestockSubscriptionController::class, 'show'])->name('restock.show');
    Route::post('/restock/{variant}', [RestockSubscriptionController::class, 'store'])->middleware('throttle:30,1')->block(10, 10)->name('restock.store');
    Route::delete('/restock/{variant}', [RestockSubscriptionController::class, 'destroy'])->middleware('throttle:30,1')->block(10, 10)->name('restock.destroy');
    Route::post('/checkout/coupon', [CheckoutCouponController::class, 'store'])->middleware('throttle:30,1')->block(10, 10)->name('checkout.coupon.store');
    Route::delete('/checkout/coupon', [CheckoutCouponController::class, 'destroy'])->middleware('throttle:30,1')->block(10, 10)->name('checkout.coupon.destroy');
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:30,1')->block(10, 10)->name('checkout.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->middleware('throttle:30,1')->block(10, 10)->name('orders.cancel');
    Route::get('/account', AccountController::class)->name('account');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->block(10, 10)->name('logout');
});
