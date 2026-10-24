<?php

// Test fixture/inspection code is piped into packaged PHP, never shipped in it.
use App\Jobs\ProcessProductImage;
use App\Jobs\SendStoreEmail;
use App\Models\MailDelivery;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\RestockSubscription;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(function (Throwable $error): never {
    file_put_contents('php://stderr', $error::class.': '.$error->getMessage()."\n");
    exit(1);
});
if (! $app->isProduction() || config('database.connections.pgsql.database') !== 'tabletop_supply_ci' || config('mail.mailers.smtp.host') !== 'mailpit' || config('app.url') !== getenv('CI_EXPECTED_URL')) {
    throw new RuntimeException('CI fixtures require the isolated production-like database and local Mailpit.');
}
$mode = getenv('CI_PROBE_MODE');
if ($mode === 'guard') {
    exit(0);
}
$stateDisk = Storage::disk('local');
$statePath = 'ci/background.json';

if ($mode === 'prepare') {
    if ($stateDisk->exists($statePath)) {
        throw new RuntimeException('Use a fresh isolated CI environment for each run.');
    }
    $user = User::create(['name' => 'CI scheduler probe', 'email' => 'ci-scheduler@example.test', 'password' => Str::random(32)]);
    $product = Product::where('slug', 'aether-dice-set')->firstOrFail();
    $variant = $product->variants()->where('stock_quantity', '>', 0)->firstOrFail();
    // No action/job is called here: only the running scheduler can discover these.
    $subscription = RestockSubscription::create(['user_id' => $user->id, 'product_variant_id' => $variant->id, 'cycle' => (string) Str::uuid()]);
    $sourcePath = 'products/originals/ci-probe.png';
    $source = imagecreatetruecolor(1600, 1000);
    ob_start();
    imagepng($source);
    $bytes = ob_get_clean();
    imagedestroy($source);
    Storage::disk('public')->put($sourcePath, $bytes);
    $image = DB::transaction(function () use ($product, $sourcePath): ProductImage {
        Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

        return ProductImage::create([
            'product_id' => $product->id, 'disk' => 'public', 'path' => $sourcePath, 'small_path' => $sourcePath,
            'source_path' => $sourcePath, 'alt' => 'CI processing probe',
            'position' => $product->images()->max('position') + 1,
            'processing_version' => (string) Str::uuid(), 'processing_status' => 'pending',
        ]);
    });
    $stateDisk->put($statePath, json_encode(['subscription' => $subscription->id, 'image' => $image->id], JSON_THROW_ON_ERROR));
} elseif ($mode === 'status' || $mode === 'redeliver') {
    $state = json_decode($stateDisk->get($statePath), true, flags: JSON_THROW_ON_ERROR);
    $subscription = RestockSubscription::findOrFail($state['subscription']);
    $image = ProductImage::findOrFail($state['image']);
    $restock = MailDelivery::where('restock_subscription_id', $subscription->id)->first();
    $orders = Order::with('items')->orderBy('id')->get();
    $deliveries = MailDelivery::where('kind', 'order')->get();
    if ($mode === 'redeliver') {
        foreach ($deliveries->concat($restock ? [$restock] : []) as $delivery) {
            SendStoreEmail::dispatch($delivery->id);
        }
        ProcessProductImage::dispatch($image->id, $image->processing_version);
    }
    $public = Storage::disk('public');
    $dimensions = [];
    if ($image->processing_status === 'ready') {
        foreach ([$image->small_path, $image->path] as $path) {
            $size = getimagesizefromstring($public->get($path));
            $dimensions[] = [$size[0], $size[1], $size['mime']];
        }
    }
    echo json_encode([
        'scheduler_dispatched' => $restock?->status === 'pending' && $image->processing_status === 'pending' && DB::table('jobs')->count() >= 2,
        'restock_sent' => $restock?->status === 'sent' && $restock?->attempts === 1 && $subscription->notified_at !== null,
        'orders_sent' => $orders->count() === 2 && $deliveries->count() === 2 && $deliveries->every(fn (MailDelivery $delivery) => $delivery->status === 'sent' && $delivery->attempts === 1),
        'orders' => $orders->map(fn (Order $order) => ['number' => $order->number, 'email' => $order->contact_email]),
        'image_ready' => $image->processing_status === 'ready' && $public->exists($image->source_path),
        'dimensions' => $dimensions,
        'image_path' => $image->path,
        'pending_jobs' => DB::table('jobs')->count(),
        'failed_jobs' => DB::table('failed_jobs')->count(),
    ], JSON_THROW_ON_ERROR)."\n";
} else {
    throw new RuntimeException('Unknown CI probe mode.');
}
