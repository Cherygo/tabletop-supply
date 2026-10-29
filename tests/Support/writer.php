<?php

// Performs one store operation on an independent PostgreSQL connection for the
// committed-fixture race tests. See Tests\Support\RunsConcurrentWriters.

use App\Actions\AdjustInventory;
use App\Actions\CancelOrder;
use App\Actions\FulfilOrder;
use App\Actions\PlaceOrder;
use App\Jobs\SendStoreEmail;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\MailDelivery;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(fgets(STDIN), true, flags: JSON_THROW_ON_ERROR);
if (! str_starts_with($input['connection']['database'], 'tabletop_supply_test')) {
    throw new RuntimeException('Concurrency writers require an isolated test database.');
}
config(['database.default' => 'pgsql', 'database.connections.pgsql' => $input['connection'], 'store' => $input['store'], 'mail.default' => 'array', 'logging.default' => 'stderr']);
DB::purge('pgsql');
try {
    if ($input['lock']) {
        [$model, $id] = $input['lock'];
        DB::beginTransaction();
        ['variant' => ProductVariant::class, 'user' => User::class, 'order' => Order::class, 'cart' => Cart::class, 'coupon' => Coupon::class, 'delivery' => MailDelivery::class][$model]::whereKey($id)->lockForUpdate()->firstOrFail();
        fwrite(STDOUT, 'locked '.DB::selectOne('SELECT pg_backend_pid() AS pid')->pid."\n");
        fflush(STDOUT);
        // Wait until the competing writer is blocked on this lock.
        fgets(STDIN);
    }
    $result = match ($input['operation']) {
        'place' => app(PlaceOrder::class)->execute(User::findOrFail($input['user_id']), $input['payload'], $input['context']),
        'cancel' => app(CancelOrder::class)->execute(Order::findOrFail($input['order_id'])),
        'fulfil' => app(FulfilOrder::class)->execute(User::findOrFail($input['user_id']), Order::findOrFail($input['order_id'])),
        'adjust' => app(AdjustInventory::class)->execute(User::findOrFail($input['user_id']), ProductVariant::findOrFail($input['variant_id']), $input['delta'], $input['note'], $input['key']),
        'deactivate' => Coupon::whereKey($input['coupon_id'])->update(['is_active' => false]),
        'add' => app(CartManager::class)->add(Cart::findOrFail($input['cart_id']), $input['variant_id'], 1),
        'send' => (new SendStoreEmail($input['delivery_id']))->handle(),
    };
    if ($input['lock']) {
        DB::commit();
    }
    fwrite(STDOUT, json_encode(['result' => 'success', 'id' => $result instanceof Model ? $result->getKey() : null], JSON_THROW_ON_ERROR)."\n");
} catch (ValidationException $error) {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    fwrite(STDOUT, json_encode(['result' => 'rejected', 'errors' => $error->errors()], JSON_THROW_ON_ERROR)."\n");
}
