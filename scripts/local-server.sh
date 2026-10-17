#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
export PHP_INI_SCAN_DIR="${PHP_INI_SCAN_DIR:-}:$PWD/docker/php/local"
exec php artisan serve "$@"
