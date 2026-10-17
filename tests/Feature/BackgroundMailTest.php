<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Filament\Resources\MailDeliveries\Pages\ManageMailDeliveries;
use App\Jobs\SendStoreEmail;
use App\Mail\OrderConfirmation;
use App\Models\MailDelivery;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class BackgroundMailTest extends TestCase
{
    use CheckoutFixture, RefreshDatabase;

    public function test_checkout_records_one_durable_email_request_and_declines_record_none(): void
    {
        Queue::fake();
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        try {
            app(PlaceOrder::class)->execute($user, [...$input, 'payment_outcome' => 'decline'], $context);
            $this->fail('A decline must fail validation.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('mail_deliveries', 0);
        }
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        app(PlaceOrder::class)->execute($user, $input, $context);
        $this->assertDatabaseCount('mail_deliveries', 1);
        $this->assertDatabaseHas('mail_deliveries', ['key' => 'order:'.$order->id, 'status' => 'pending']);
        Queue::assertPushed(SendStoreEmail::class, 1);
        Queue::assertPushed(SendStoreEmail::class, fn ($job) => $job->afterCommit === true);
    }

    public function test_duplicate_jobs_send_once_and_receipt_uses_immutable_order_prices(): void
    {
        Mail::fake();
        $order = Order::factory()->create();
        $order->items()->create(['product_variant_id' => ProductVariant::factory()->create()->id, 'product_name' => 'Demo Dice', 'variant_name' => 'Ivory', 'sku' => 'DEMO', 'options' => [], 'unit_price_minor' => 2400, 'quantity' => 1, 'total_minor' => 2400]);
        $delivery = MailDelivery::create(['key' => 'order:'.$order->id, 'kind' => 'order', 'order_id' => $order->id]);
        (new SendStoreEmail($delivery->id))->handle();
        (new SendStoreEmail($delivery->id))->handle();
        Mail::assertSent(OrderConfirmation::class, 1);
        Mail::assertSent(OrderConfirmation::class, fn ($mail) => $mail->hasTo($order->contact_email));
        $this->assertSame('sent', $delivery->fresh()->status);
        $this->assertSame(1, $delivery->fresh()->attempts);
        $mail = new OrderConfirmation($order->load('items'), $delivery->id);
        $mail->assertSeeInHtml('Demo Dice')->assertSeeInHtml('No payment was taken.')->assertSeeInHtml('€29.00');
    }

    public function test_transport_interruption_is_not_automatically_resent(): void
    {
        $order = Order::factory()->create();
        $delivery = MailDelivery::create(['key' => 'order:'.$order->id, 'kind' => 'order', 'order_id' => $order->id]);
        $mailer = Mail::mailer();
        Mail::shouldReceive('mailer')->andReturn($mailer);
        Mail::shouldReceive('to')->once()->with($order->contact_email)->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new RuntimeException('Simulated ambiguous timeout'));
        (new SendStoreEmail($delivery->id))->handle();
        $this->assertSame('uncertain', $delivery->fresh()->status);
        (new SendStoreEmail($delivery->id))->handle();
        $this->assertNull($delivery->fresh()->sent_at);
    }

    public function test_scheduler_recovers_pending_work_and_flags_stale_sending_without_resending_it(): void
    {
        Queue::fake();
        $order = Order::factory()->create();
        $pending = MailDelivery::create(['key' => 'order:'.$order->id, 'kind' => 'order', 'order_id' => $order->id]);
        $stale = MailDelivery::create(['key' => 'stale:'.$order->id, 'kind' => 'order', 'order_id' => $order->id, 'status' => 'sending', 'attempted_at' => now()->subMinutes(6)]);
        $this->artisan('background:dispatch')->assertSuccessful();
        Queue::assertPushed(SendStoreEmail::class, fn ($job) => $job->deliveryId === $pending->id);
        Queue::assertNotPushed(SendStoreEmail::class, fn ($job) => $job->deliveryId === $stale->id);
        $this->assertSame('uncertain', $stale->fresh()->status);
    }

    public function test_admin_can_review_and_retry_but_customers_cannot_access_delivery_records(): void
    {
        Queue::fake();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $order = Order::factory()->create();
        $delivery = MailDelivery::create(['key' => 'order:'.$order->id, 'kind' => 'order', 'order_id' => $order->id, 'status' => 'uncertain']);
        $this->actingAs(User::factory()->create());
        Livewire::test(ManageMailDeliveries::class)->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        Livewire::test(ManageMailDeliveries::class)->searchTable($order->number)->assertCanSeeTableRecords([$delivery])->callTableAction('retry', $delivery);
        $this->assertSame('pending', $delivery->fresh()->status);
        Queue::assertPushed(SendStoreEmail::class);
    }

    public function test_rollback_discards_the_email_request_with_the_order(): void
    {
        Queue::fake();
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        DB::beginTransaction();
        app(PlaceOrder::class)->execute($user, $input, $context);
        DB::rollBack();
        $this->assertDatabaseCount('mail_deliveries', 0);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
    }
}
