#!/usr/bin/env bash
#
# Deploy Helpdesk Pro on a Linux server.
# Run from the project root as the same user that owns the files.
# Optional: BUILD_ASSETS=1 makes the script run "npm ci && npm run build".
#
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PHP_BIN="${PHP_BIN:-php}"
cd "$APP_DIR"

echo "==> Maintenance mode"
"$PHP_BIN" artisan down --retry=30

# Always come back online, even when a later step fails.
trap '"$PHP_BIN" artisan up || true' EXIT

if [ "${BUILD_ASSETS:-0}" = "1" ]; then
    echo "==> Frontend assets"
    npm ci
    npm run build
fi

echo "==> Composer packages (no dev packages)"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "==> Database migrations"
"$PHP_BIN" artisan migrate --force

echo "==> Storage link"
"$PHP_BIN" artisan storage:link --force

echo "==> Production caches (config, events, routes, views)"
"$PHP_BIN" artisan optimize

echo "==> Restart queue workers"
"$PHP_BIN" artisan queue:restart

echo "==> Back online"
"$PHP_BIN" artisan up
trap - EXIT
