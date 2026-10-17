#!/bin/sh
set -eu
# Cache only after runtime secrets have been injected, never during image build.
if [ -z "${APP_KEY:-}" ]; then
    echo 'APP_KEY must be supplied at runtime.' >&2
    exit 1
fi
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction
exec docker-php-entrypoint "$@"
