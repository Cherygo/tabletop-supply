<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guests_and_customers_cannot_access_any_admin_resource(): void
    {
        $paths = ['/admin', '/admin/products', '/admin/products/create', '/admin/categories', '/admin/product-variants', '/admin/product-images', '/admin/orders', '/admin/stock-movements'];
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
        $this->actingAs(User::factory()->create());
        foreach ($paths as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_default_local_admin_can_log_in_with_username_and_password(): void
    {
        $this->artisan('demo:admin')->assertSuccessful();
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('admin', $admin->password));
        Livewire::test(Login::class)->fillForm(['email' => ' ADMIN ', 'password' => 'admin'])->call('authenticate')->assertHasNoFormErrors()->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        foreach (['/admin', '/admin/products', '/admin/product-variants', '/admin/product-images', '/admin/categories', '/admin/orders', '/admin/stock-movements'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_customer_credentials_are_rejected_by_the_admin_login(): void
    {
        $customer = User::factory()->create(['password' => 'customer123']);
        Livewire::test(Login::class)->fillForm(['email' => $customer->email, 'password' => 'customer123'])->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_admin_sign_out_returns_to_the_homepage_and_ends_the_session(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('filament.admin.auth.logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_registration_cannot_assign_admin_fields(): void
    {
        $this->post(route('register.store'), ['name' => 'Demo Player', 'email' => 'player@example.test', 'password' => 'demo1234', 'password_confirmation' => 'demo1234', 'is_admin' => true, 'username' => 'admin'])->assertSessionHasNoErrors();
        $customer = User::where('email', 'player@example.test')->firstOrFail();
        $this->assertFalse($customer->is_admin);
        $this->assertNull($customer->username);
        $this->get('/admin')->assertForbidden();
    }

    public function test_admin_setup_is_repeatable_and_does_not_reset_an_existing_password(): void
    {
        $this->artisan('demo:admin')->assertSuccessful();
        User::where('username', 'admin')->firstOrFail()->update(['password' => 'changed-admin123']);
        $this->artisan('demo:admin')->assertSuccessful();
        $this->assertDatabaseCount('users', 1);
        $this->assertTrue(Hash::check('changed-admin123', User::first()->password));
    }

    public function test_default_admin_setup_is_not_available_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('demo:admin')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }
}
