<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_registration_accepts_eight_characters_and_normalizes_email_without_exposing_password(): void
    {
        $this->post(route('register.store'), ['name' => 'Demo Player', 'email' => 'PLAYER@EXAMPLE.TEST', 'password' => 'demo1234', 'password_confirmation' => 'demo1234'])->assertRedirect(route('cart.index'));
        $user = User::first();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('player@example.test', $user->email);
        $this->assertTrue(Hash::check('demo1234', $user->password));
        $this->get(route('account'))->assertInertia(fn (Assert $page) => $page->component('Account')->where('auth.user.email', 'player@example.test')->missing('auth.user.password')->missing('auth.user.remember_token'));
    }

    public function test_registration_rejects_seven_character_passwords(): void
    {
        $this->post(route('register.store'), ['name' => 'Demo Player', 'email' => 'player@example.test', 'password' => 'demo123', 'password_confirmation' => 'demo123'])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email_case_and_weak_or_unconfirmed_passwords(): void
    {
        User::factory()->create(['email' => 'same@example.test']);
        $this->post(route('register.store'), ['name' => 'Demo', 'email' => 'SAME@EXAMPLE.TEST', 'password' => 'short', 'password_confirmation' => 'different'])->assertSessionHasErrors(['email', 'password']);
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_login_normalizes_email_and_supports_remember_me(): void
    {
        $user = User::factory()->create(['email' => 'player@example.test', 'password' => 'tabletop-demo123']);
        $this->post(route('login.store'), ['email' => 'PLAYER@EXAMPLE.TEST', 'password' => 'tabletop-demo123', 'remember' => true])->assertRedirect(route('cart.index'))->assertCookie(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_credentials_do_not_authenticate_and_are_rate_limited(): void
    {
        $email = 'wrong@example.test';
        $key = 'login:'.hash('sha256', $email.'|127.0.0.1');
        RateLimiter::clear($key);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        }
        $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect'])->assertSessionHasErrors('email')->assertSessionHas('errors', fn ($errors) => str_starts_with($errors->first('email'), 'Too many sign-in attempts.'));
        $this->assertGuest();
        RateLimiter::clear($key);
    }

    public function test_account_requires_login_and_successful_login_returns_to_intended_page(): void
    {
        $user = User::factory()->create(['password' => 'tabletop-demo123']);
        $this->get(route('account'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'tabletop-demo123'])->assertRedirect(route('account'));
    }

    public function test_logout_clears_the_session_and_authenticated_users_skip_guest_forms(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('login'))->assertRedirect(route('account'));
        $this->withSession(['guest_cart_token' => str_repeat('g', 64)])->post(route('logout'))->assertRedirect(route('home'))->assertSessionMissing('guest_cart_token');
        $this->assertGuest();
    }
}
