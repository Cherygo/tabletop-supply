<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\CartManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/AuthForm', ['mode' => 'login']);
    }

    public function store(LoginRequest $request, CartManager $carts): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();
        $adjusted = $carts->mergeGuest($request, $request->user());
        Inertia::clearHistory();

        return redirect()->intended(route('cart.index'))->with('status', $adjusted ? 'Signed in. Your carts were combined; quantities were adjusted to available stock.' : 'Signed in. Your cart is saved to your account.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return to_route('home')->with('status', 'Signed out.');
    }
}
