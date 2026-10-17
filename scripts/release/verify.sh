#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
./scripts/release/compose.sh exec -T web php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->isProduction() || config('app.debug')) { throw new RuntimeException('Expected production configuration.'); }
foreach (app(App\Services\ReleaseReadiness::class)->checks() as $name => $ready) {
    if (! $ready) { throw new RuntimeException('Readiness failed: '.$name); }
}
foreach (['pdo_pgsql', 'gd', 'intl', 'zip', 'exif', 'pcntl', 'Zend OPcache'] as $extension) {
    if (! extension_loaded($extension)) { throw new RuntimeException('Missing extension: '.$extension); }
}
foreach (['.env', 'public/hot', 'vendor/bin/phpunit', '/usr/local/bin/node', '/usr/local/bin/composer'] as $path) {
    if (file_exists($path)) { throw new RuntimeException('Unexpected development artifact: '.$path); }
}
if (! is_link('public/storage') || ! is_file('public/js/filament/filament/app.js')) { throw new RuntimeException('Missing storage link or Filament assets.'); }
if (posix_getuid() === 0) { throw new RuntimeException('Application must not run as root.'); }
foreach (['/up', '/ready', '/catalog'] as $path) {
    if (file_get_contents('http://127.0.0.1:8080'.$path) === false) { throw new RuntimeException('HTTP check failed: '.$path); }
}
echo json_encode([
    'revision' => trim(file_get_contents('RELEASE')),
    'runtime_verified' => true,
    'users' => App\Models\User::count(),
    'products' => App\Models\Product::count(),
    'orders' => App\Models\Order::count(),
    'pending_jobs' => Illuminate\Support\Facades\DB::table('jobs')->count(),
], JSON_THROW_ON_ERROR)."\n";
PHP
# The database service must not publish a host port.
if test -n "$(docker port "$(./scripts/release/compose.sh ps -q postgres)")"; then
    echo 'Unexpected published PostgreSQL port.' >&2
    exit 1
fi
./scripts/release/compose.sh ps --format '{{.Service}} {{.State}} {{.Health}}'
