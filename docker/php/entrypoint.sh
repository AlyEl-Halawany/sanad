#!/bin/sh
set -e

# The image is immutable, so the writable paths are prepared at start rather
# than baked in. Everything else is read-only at runtime.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

php artisan config:cache --no-ansi
php artisan route:cache --no-ansi
php artisan view:cache --no-ansi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-ansi
fi

exec "$@"
