<?php

use App\Actions\PlaceOrder;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
if ($input['connection']['database'] !== 'tabletop_supply_test') {
    throw new RuntimeException('Coupon races require the isolated test database.');
}
config(['database.default' => 'pgsql', 'database.connections.pgsql' => $input['connection'], 'store' => $input['store']]);
DB::purge('pgsql');
try {
    DB::beginTransaction();
    if (($input['operation'] ?? 'place') === 'deactivate') {
        Coupon::whereKey($input['coupon_id'])->update(['is_active' => false]);
        fwrite(STDOUT, "locked\n");
        fflush(STDOUT);
        usleep(400000);
        DB::commit();
        fwrite(STDOUT, json_encode(['result' => 'success'])."\n");
    } else {
        if ($input['hold_lock']) {
            User::whereKey($input['user_id'])->lockForUpdate()->firstOrFail();
            fwrite(STDOUT, "locked\n");
            fflush(STDOUT);
            usleep(400000);
        }
        $order = app(PlaceOrder::class)->execute(User::findOrFail($input['user_id']), $input['payload'], $input['context']);
        DB::commit();
        fwrite(STDOUT, json_encode(['result' => 'success', 'order_id' => $order->id])."\n");
    }
} catch (ValidationException $error) {
    while (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    fwrite(STDOUT, json_encode(['result' => 'rejected', 'errors' => $error->errors()])."\n");
}
