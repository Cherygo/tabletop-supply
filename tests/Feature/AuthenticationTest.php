<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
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
        $this->get(route('account'))->assertViewHas('page', fn (array $page) => $page['clearHistory'] && $page['encryptHistory'])->assertInertia(fn (Assert $page) => $page->component('Account')->where('auth.user.email', 'player@example.test')->missing('auth.user.password')->missing('auth.user.remember_token'));
        $this->get(route('account'))->assertViewHas('page', fn (array $page) => ! isset($page['clearHistory']));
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
        $this->get(route('cart.index'))->assertViewHas('page', fn (array $page) => $page['clearHistory'] && $page['encryptHistory']);
    }

    public function test_registration_has_its_own_ten_attempt_limit_after_other_guest_requests(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.17']);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route('login.store'), ['email' => 'registration-limit@example.test', 'password' => 'incorrect'])
                ->assertRedirect();
        }

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route('register.store'), [])->assertRedirect()->assertSessionHasErrors('email');
        }

        $this->post(route('register.store'), [])->assertTooManyRequests();
        $this->assertDatabaseCount('users', 0);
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

    public function test_expired_inertia_visits_navigate_to_login_and_keep_the_intended_receipt(): void
    {
        $user = User::factory()->create(['password' => 'demo1234']);
        $order = Order::factory()->for($user)->create();
        $receipt = route('orders.show', $order);

        $this->withHeaders(['X-Inertia' => 'true', 'Accept' => 'text/html'])
            ->get($receipt)
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', $receipt)
            ->assertSessionHas('url.intended', $receipt);

        $this->flushHeaders();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'demo1234'])
            ->assertRedirect($receipt);
    }

    public function test_expired_inertia_posts_keep_the_normal_login_redirect(): void
    {
        $this->withHeaders(['X-Inertia' => 'true', 'Accept' => 'text/html'])
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertHeaderMissing('X-Inertia-Location');
    }

    public function test_expired_inertia_json_requests_still_receive_an_unauthenticated_response(): void
    {
        $this->withHeaders(['X-Inertia' => 'true'])->getJson(route('account'))
            ->assertUnauthorized()
            ->assertHeaderMissing('X-Inertia-Location');
    }

    public function test_logout_clears_the_session_and_authenticated_users_skip_guest_forms(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('login'))->assertRedirect(route('account'));
        $this->withSession(['guest_cart_token' => str_repeat('g', 64)])->post(route('logout'))->assertRedirect(route('home'))->assertSessionMissing('guest_cart_token');
        $this->assertGuest();
        $this->get(route('home'))->assertViewHas('page', fn (array $page) => $page['clearHistory'] && $page['encryptHistory']);
        $this->get(route('account'))->assertRedirect(route('login'));
    }

    #[DataProvider('guestAuthRoutes')]
    public function test_authenticated_users_cannot_get_or_submit_any_guest_auth_route(string $method, string $route, bool $inertia): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Direct document requests and Inertia links must enforce the same guard.
        $version = $this->get(route('account'))->inertiaPage()['version'];

        $headers = $inertia ? ['X-Inertia' => 'true', 'X-Inertia-Version' => $version, 'X-Requested-With' => 'XMLHttpRequest'] : [];
        $parameters = $route === 'password.reset' ? ['token' => 'unused-token'] : [];
        $this->call($method, route($route, $parameters), server: $this->transformHeadersToServerVars($headers))->assertRedirect(route('account'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public static function guestAuthRoutes(): iterable
    {
        foreach ([false, true] as $inertia) {
            foreach (['register', 'login', 'password.request', 'password.reset'] as $route) {
                yield $route.($inertia ? ' inertia' : ' document') => ['GET', $route, $inertia];
            }

            foreach (['register.store', 'login.store', 'password.email', 'password.store'] as $route) {
                yield $route.($inertia ? ' inertia' : ' document') => ['POST', $route, $inertia];
            }
        }
    }

    public function test_failed_authentication_does_not_invalidate_browser_history(): void
    {
        $this->post(route('login.store'), ['email' => 'missing@example.test', 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->get(route('login'))->assertViewHas('page', fn (array $page) => ! isset($page['clearHistory']));

        $this->post(route('register.store'), [])->assertSessionHasErrors('email');
        $this->get(route('register'))->assertViewHas('page', fn (array $page) => ! isset($page['clearHistory']));
    }
}
