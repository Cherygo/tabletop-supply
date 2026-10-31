<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\CartManager;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/AuthForm', ['mode' => 'register']);
    }

    public function store(RegisterRequest $request, CartManager $carts): RedirectResponse
    {
        $user = User::create($request->only('name', 'email', 'password'));
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        $adjusted = $carts->mergeGuest($request, $user);
        Inertia::clearHistory();

        return redirect()->intended(route('cart.index'))->with('status', $adjusted ? 'Account created. Your carts were combined; quantities were adjusted to available stock.' : 'Account created. Your cart is saved to your account.');
    }
}
