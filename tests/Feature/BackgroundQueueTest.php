<?php

namespace Tests\Feature;

use App\Actions\PlaceOrder;
use App\Jobs\ProcessProductImage;
use App\Jobs\SendStoreEmail;
use App\Mail\OrderConfirmation;
use App\Models\MailDelivery;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\StoreMail;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Support\CheckoutFixture;
use Tests\TestCase;

class BackgroundQueueTest extends TestCase
{
    use CheckoutFixture, DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        config(['queue.default' => 'database']);
    }

    private function workOnce(): void
    {
        Artisan::call('queue:work', ['connection' => 'database', '--once' => true, '--sleep' => 0, '--timeout' => 60]);
    }

    public function test_database_queue_only_sees_the_confirmation_after_checkout_commits(): void
    {
        Mail::fake();
        [$user, $cart, $variant, $input, $context] = $this->checkoutFixture();
        DB::beginTransaction();
        app(PlaceOrder::class)->execute($user, $input, $context);
        DB::rollBack();
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('mail_deliveries', 0);
        DB::beginTransaction();
        $order = app(PlaceOrder::class)->execute($user, $input, $context);
        $this->assertDatabaseCount('jobs', 0);
        Mail::assertNothingSent();
        DB::commit();
        $this->assertDatabaseCount('jobs', 1);
        $this->workOnce();
        Mail::assertSent(OrderConfirmation::class, 1);
        $this->assertDatabaseHas('mail_deliveries', ['order_id' => $order->id, 'status' => 'sent']);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_real_database_worker_failure_can_be_repaired_and_retried(): void
    {
        Storage::fake('public');
        $image = ProductImage::withoutEvents(fn () => ProductImage::create(['product_id' => Product::factory()->create()->id, 'disk' => 'public', 'path' => 'products/missing.png', 'small_path' => 'products/missing.png', 'source_path' => 'products/missing.png', 'processing_version' => (string) Str::uuid(), 'processing_status' => 'pending', 'alt' => 'Recovery demo', 'position' => 0]));
        $job = new ProcessProductImage($image->id, $image->processing_version);
        $job->tries = 1;
        dispatch($job);
        $this->workOnce();
        $this->assertSame('failed', $image->fresh()->processing_status);
        $this->assertDatabaseCount('failed_jobs', 1);
        $uuid = DB::table('failed_jobs')->value('uuid');
        $repaired = UploadedFile::fake()->image('repaired.png', 800, 600);
        Storage::disk('public')->put('products/missing.png', file_get_contents($repaired->getRealPath()));
        $this->artisan('queue:retry', ['id' => [$uuid]])->assertSuccessful();
        $this->workOnce();
        $this->assertSame('ready', $image->fresh()->processing_status);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_email_preparation_failure_can_be_repaired_and_retried_before_any_transport_attempt(): void
    {
        Mail::fake();
        $brokenTemplate = true;
        View::composer('mail.order-confirmation', function () use (&$brokenTemplate): void {
            if ($brokenTemplate) {
                throw new RuntimeException('Deliberate email preparation failure.');
            }
        });
        $order = Order::factory()->create();
        $delivery = MailDelivery::create(['key' => 'order:'.$order->id, 'kind' => 'order', 'order_id' => $order->id]);
        $job = new SendStoreEmail($delivery->id);
        $job->tries = 1;
        dispatch($job);
        $this->workOnce();
        $this->assertSame('failed', $delivery->fresh()->status);
        $this->assertSame(0, $delivery->fresh()->attempts);
        $this->assertNull($delivery->fresh()->sent_at);
        $this->assertDatabaseCount('failed_jobs', 1);
        Mail::assertNothingSent();

        $brokenTemplate = false;
        app(StoreMail::class)->retry($delivery);
        $this->workOnce();
        $this->assertSame('sent', $delivery->fresh()->status);
        $this->assertSame(1, $delivery->fresh()->attempts);
        Mail::assertSent(OrderConfirmation::class, 1);
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_competing_workers_claim_one_email_on_independent_postgresql_connections(): void
    {
        $order = Order::factory()->create();
        $delivery = MailDelivery::create(['key' => 'order:'.$order->id, 'kind' => 'order', 'order_id' => $order->id]);
        $first = $this->writer($delivery, true);
        $this->assertSame("locked\n", fgets($first[1][1]));
        $second = $this->writer($delivery, false);
        foreach ([$first, $second] as [$process, $pipes]) {
            $output = stream_get_contents($pipes[1]);
            $errors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $this->assertSame(0, proc_close($process), $errors.$output);
            $this->assertSame('sent', json_decode($output, true, flags: JSON_THROW_ON_ERROR)['status'], $errors);
        }
        $this->assertSame(1, $delivery->fresh()->attempts);
    }

    private function writer(MailDelivery $delivery, bool $hold): array
    {
        $process = proc_open([PHP_BINARY, base_path('tests/Support/background-writer.php')], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, base_path());
        fwrite($pipes[0], json_encode(['connection' => config('database.connections.pgsql'), 'delivery_id' => $delivery->id, 'hold' => $hold], JSON_THROW_ON_ERROR));
        fclose($pipes[0]);

        return [$process, $pipes];
    }
}
