<?php

use App\Jobs\SendStoreEmail;
use App\Models\MailDelivery;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
if ($input['connection']['database'] !== 'tabletop_supply_test') {
    throw new RuntimeException('Background race tests require the isolated test database.');
}
config(['database.default' => 'pgsql', 'database.connections.pgsql' => $input['connection'], 'mail.default' => 'array', 'logging.default' => 'stderr']);
DB::purge('pgsql');
if ($input['hold']) {
    DB::beginTransaction();
    MailDelivery::whereKey($input['delivery_id'])->lockForUpdate()->firstOrFail();
    fwrite(STDOUT, "locked\n");
    fflush(STDOUT);
    usleep(400000);
}
(new SendStoreEmail($input['delivery_id']))->handle();
if ($input['hold']) {
    DB::commit();
}
echo json_encode(['status' => MailDelivery::findOrFail($input['delivery_id'])->status], JSON_THROW_ON_ERROR);
