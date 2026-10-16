<?php

use App\Actions\CancelOrder;
use App\Actions\PlaceOrder;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
if ($input['connection']['database'] !== 'tabletop_supply_test') {
    throw new RuntimeException('Checkout concurrency checks require the isolated test database.');
}
config(['database.default' => 'pgsql', 'database.connections.pgsql' => $input['connection'], 'store' => $input['store']]);
DB::purge('pgsql');
try {
    if ($input['hold_lock']) {
        DB::beginTransaction();
        match ($input['lock']) {
            'variant' => ProductVariant::whereKey($input['variant_id'])->lockForUpdate()->firstOrFail(),
            'user' => User::whereKey($input['user_id'])->lockForUpdate()->firstOrFail(),
            'order' => Order::whereKey($input['order_id'])->lockForUpdate()->firstOrFail(),
        };
        fwrite(STDOUT, "locked\n");
        fflush(STDOUT);
        usleep(400000);
    }
    $order = $input['operation'] === 'cancel'
        ? app(CancelOrder::class)->execute(Order::findOrFail($input['order_id']))
        : app(PlaceOrder::class)->execute(User::findOrFail($input['user_id']), $input['payload'], $input['context']);
    if ($input['hold_lock']) {
        DB::commit();
    }
    fwrite(STDOUT, json_encode(['result' => 'success', 'order_id' => $order->id], JSON_THROW_ON_ERROR)."\n");
} catch (ValidationException $error) {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    fwrite(STDOUT, json_encode(['result' => 'rejected', 'errors' => $error->errors()], JSON_THROW_ON_ERROR)."\n");
}
