#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
# This script deliberately resets only the project's dedicated test database.
export APP_ENV=testing DB_CONNECTION=pgsql DB_DATABASE=tabletop_supply_test DB_URL=''
export APP_URL=http://127.0.0.1:8002 MAIL_MAILER=array QUEUE_CONNECTION=database
export SESSION_COOKIE=tabletop_browser_test SESSION_DRIVER=database CACHE_STORE=array
php artisan config:clear --no-interaction
php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (config("database.connections.pgsql.database") !== "tabletop_supply_test" || config("database.default") !== "pgsql" || ! $app->environment("testing")) { throw new RuntimeException("Browser tests require isolated PostgreSQL test storage."); }'
php artisan migrate:fresh --seed --force --no-interaction
export APP_ENV=browser-testing
export PHP_INI_SCAN_DIR="${PHP_INI_SCAN_DIR:-}:$PWD/docker/php/local"
exec php artisan serve --host=127.0.0.1 --port=8002 --no-reload
