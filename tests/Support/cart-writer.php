<?php

use App\Models\Cart;
use App\Services\CartManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
if ($input['connection']['database'] !== 'tabletop_supply_test') {
    throw new RuntimeException('Cart concurrency checks require the isolated test database.');
}
config(['database.default' => 'pgsql', 'database.connections.pgsql' => $input['connection']]);
DB::purge('pgsql');
$cart = Cart::findOrFail($input['cart_id']);
if ($input['hold_lock']) {
    DB::beginTransaction();
    Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
    fwrite(STDOUT, "locked\n");
    fflush(STDOUT);
    usleep(400000);
}
app(CartManager::class)->add($cart, $input['variant_id'], 1);
if ($input['hold_lock']) {
    DB::commit();
}
fwrite(STDOUT, "added\n");
