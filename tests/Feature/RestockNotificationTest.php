<?php

namespace Tests\Feature;

use App\Actions\AdjustInventory;
use App\Jobs\SendStoreEmail;
use App\Mail\BackInStock;
use App\Models\MailDelivery;
use App\Models\ProductVariant;
use App\Models\RestockSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RestockNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Queue::fake();
    }

    private function subscription(): RestockSubscription
    {
        $user = User::factory()->create();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 0]);
        $this->actingAs($user)->from(route('products.show', $variant->product))->post(route('restock.store', $variant), ['user_id' => User::factory()->create()->id])->assertSessionHasNoErrors();

        return RestockSubscription::where('user_id', $user->id)->firstOrFail();
    }

    public function test_account_required_and_subscriptions_are_owned_unique_and_limited_to_unavailable_options(): void
    {
        $variant = ProductVariant::factory()->create(['stock_quantity' => 0]);
        $this->get(route('restock.show', $variant))->assertRedirect(route('login'));
        $this->post(route('restock.store', $variant))->assertRedirect(route('login'));
        $subscription = $this->subscription();
        $this->post(route('restock.store', $subscription->variant))->assertSessionHasNoErrors()->assertSessionHas('toast.message', 'We’ll email you when this option is in stock again.');
        $this->assertDatabaseCount('restock_subscriptions', 1);
        $this->get(route('products.show', ['product' => $subscription->variant->product, 'variant' => $subscription->product_variant_id]))->assertInertia(fn (Assert $page) => $page->where('restock.active', true)->where('restockVariantIds', [$subscription->product_variant_id]));
        $this->actingAs(User::factory()->create())->delete(route('restock.destroy', $subscription->variant))->assertSessionHasNoErrors();
        $this->assertTrue($subscription->fresh()->isActive());
        $this->get(route('catalogue.index'))->assertInertia(fn (Assert $page) => $page->where('restockVariantIds', []));
        $available = ProductVariant::factory()->create(['stock_quantity' => 1]);
        $this->post(route('restock.store', $available))->assertSessionHasErrors('restock');
        $available->update(['is_active' => false]);
        $this->post(route('restock.store', $available))->assertNotFound();
        $subscription->variant->product->update(['is_published' => false]);
        $this->post(route('restock.store', $subscription->variant))->assertNotFound();
    }

    public function test_audited_restock_notifies_once_without_reserving_or_deducting_inventory(): void
    {
        Mail::fake();
        $subscription = $this->subscription();
        $admin = User::factory()->create(['is_admin' => true]);
        app(AdjustInventory::class)->execute($admin, $subscription->variant, 2, 'Demo restock', (string) Str::uuid());
        $delivery = MailDelivery::firstOrFail();
        Queue::assertPushed(SendStoreEmail::class, fn ($job) => $job->afterCommit === true);
        (new SendStoreEmail($delivery->id))->handle();
        (new SendStoreEmail($delivery->id))->handle();
        Mail::assertSent(BackInStock::class, 1);
        Mail::assertSent(BackInStock::class, fn ($mail) => $mail->hasTo($subscription->user->email));
        $this->assertNotNull($subscription->fresh()->notified_at);
        $this->assertSame(2, $subscription->variant->fresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->artisan('background:dispatch')->assertSuccessful();
        $this->assertDatabaseCount('mail_deliveries', 1);
    }

    public function test_cancelled_subscription_and_changed_stock_or_publication_are_rechecked_by_worker(): void
    {
        Mail::fake();
        $subscription = $this->subscription();
        $subscription->variant->update(['stock_quantity' => 1]);
        $delivery = MailDelivery::firstOrFail();
        $this->delete(route('restock.destroy', $subscription->variant))->assertSessionHasNoErrors();
        (new SendStoreEmail($delivery->id))->handle();
        Mail::assertNothingSent();
        $this->assertSame('cancelled', $delivery->fresh()->status);
        $subscription->refresh()->update(['cancelled_at' => null]);
        $subscription->variant->update(['stock_quantity' => 0]);
        $delivery->update(['status' => 'pending']);
        (new SendStoreEmail($delivery->id))->handle();
        $this->assertNull($subscription->fresh()->notified_at);
        $subscription->variant->update(['stock_quantity' => 1]);
        $this->assertSame('pending', $delivery->fresh()->status);
        $subscription->variant->product->update(['is_published' => false]);
        (new SendStoreEmail($delivery->id))->handle();
        Mail::assertNothingSent();
        $subscription->variant->product->update(['is_published' => true]);
        $this->artisan('background:dispatch')->assertSuccessful();
        (new SendStoreEmail($delivery->id))->handle();
        Mail::assertSent(BackInStock::class, 1);
    }

    public function test_signed_unsubscribe_requires_confirmation_and_old_cycle_links_cannot_cancel_a_new_request(): void
    {
        $subscription = $this->subscription();
        $url = URL::signedRoute('restock.unsubscribe', ['subscription' => $subscription->id, 'cycle' => $subscription->cycle]);
        auth()->logout();
        $this->get($url)->assertOk();
        $this->assertTrue($subscription->fresh()->isActive());
        $this->get($url.'x')->assertForbidden();
        $this->from($url)->post($url)->assertRedirect($url);
        $this->assertFalse($subscription->fresh()->isActive());
        $this->actingAs($subscription->user)->post(route('restock.store', $subscription->variant))->assertSessionHasNoErrors();
        $this->assertNotSame($subscription->cycle, $subscription->fresh()->cycle);
        $this->post($url)->assertForbidden();
        $this->assertTrue($subscription->fresh()->isActive());
    }

    public function test_rollbacks_and_old_cycles_never_send_notifications_for_new_subscriptions(): void
    {
        Mail::fake();
        $subscription = $this->subscription();
        DB::beginTransaction();
        $subscription->variant->update(['stock_quantity' => 1]);
        DB::rollBack();
        $this->assertDatabaseCount('mail_deliveries', 0);
        $subscription->variant->refresh()->update(['stock_quantity' => 1]);
        $delivery = MailDelivery::firstOrFail();
        $subscription->update(['cycle' => (string) Str::uuid()]);
        (new SendStoreEmail($delivery->id))->handle();
        Mail::assertNothingSent();
        $this->assertSame('cancelled', $delivery->fresh()->status);
    }
}
