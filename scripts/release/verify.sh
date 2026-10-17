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
foreach (['.env', 'public/hot', '.phpunit.cache', '.phpunit.result.cache', '.idea', '.vscode', '.codex', 'vendor/bin/phpunit', '/usr/local/bin/node', '/usr/local/bin/composer'] as $path) {
    if (file_exists($path)) { throw new RuntimeException('Unexpected development artifact: '.$path); }
}
if (! is_link('public/storage') || ! is_file('public/js/filament/filament/app.js')) { throw new RuntimeException('Missing storage link or Filament assets.'); }
if (posix_getuid() === 0) { throw new RuntimeException('Application must not run as root.'); }
foreach (['/up', '/ready', '/catalog'] as $path) {
    if (file_get_contents('http://127.0.0.1:8080'.$path) === false) { throw new RuntimeException('HTTP check failed: '.$path); }
}
// Exercise the actual public symlink: PHP-like uploads must never execute.
$public = Illuminate\Support\Facades\Storage::disk('public');
foreach (['php', 'PHP', 'phtml', 'phar'] as $extension) {
    $probe = 'release-check/probe-'.bin2hex(random_bytes(8)).'.'.$extension;
    try {
        $public->put($probe, '<?php echo "unexpected execution";');
        foreach (['', '/extra'] as $suffix) {
            $response = Illuminate\Support\Facades\Http::timeout(5)->get('http://127.0.0.1:8080/storage/'.$probe.$suffix);
            if ($response->status() !== 403) { throw new RuntimeException('Uploaded script was not denied.'); }
        }
    } finally {
        $public->delete($probe);
    }
}
$directory = 'release-check/override-'.bin2hex(random_bytes(8));
try {
    $public->put($directory.'/.htaccess', 'Require all denied');
    $public->put($directory.'/static.txt', 'static upload');
    $response = Illuminate\Support\Facades\Http::timeout(5)->get('http://127.0.0.1:8080/storage/'.$directory.'/static.txt');
    if ($response->status() !== 200 || $response->body() !== 'static upload') { throw new RuntimeException('Upload directory overrides were not disabled.'); }
} finally {
    $public->deleteDirectory($directory);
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
