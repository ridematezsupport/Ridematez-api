#!/bin/sh
set -e

PORT="${PORT:-10000}"

# Ensure storage directories exist on fresh container start
mkdir -p storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache

# Ensure SQLite file exists if DB_CONNECTION=sqlite is used
if [ "${DB_CONNECTION}" = "sqlite" ] && [ -n "${DB_DATABASE}" ] && [ "${DB_DATABASE}" != ":memory:" ]; then
    mkdir -p "$(dirname "${DB_DATABASE}")"
    touch "${DB_DATABASE}"
fi

# Refresh caches so Render environment variables are picked up
php artisan config:clear

# Run migrations automatically (won't block server boot if DB isn't attached yet)
if [ -n "${DB_CONNECTION}" ]; then
    php artisan migrate --force || echo "[Ridematez] Warning: migration failed. Check DB_* environment variables on Render."
fi

echo "[Ridematez] Starting API server on 0.0.0.0:${PORT}"
exec php artisan serve --host=0.0.0.0 --port="${PORT}"
