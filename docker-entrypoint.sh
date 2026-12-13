#!/bin/sh

# Create required Laravel storage directories
mkdir -p /app/storage/framework/cache/data
mkdir -p /app/storage/framework/sessions
mkdir -p /app/storage/framework/views
mkdir -p /app/storage/logs

# Ensure SQLite database exists (directory is a mounted volume)
mkdir -p /app/database/sqlite
if [ ! -f /app/database/sqlite/database.sqlite ]; then
    touch /app/database/sqlite/database.sqlite
fi

# Run database migrations
php artisan migrate --force

# Generate persistent Passport OAuth keys in the mounted sqlite volume when MCP is enabled
if [ "${CONAO_MCP_ENABLED:-false}" = "true" ] && [ -z "${PASSPORT_PRIVATE_KEY:-}" ]; then
    mkdir -p /app/database/sqlite/passport
    if [ ! -f /app/database/sqlite/passport/oauth-private.key ]; then
        php artisan passport:keys --no-interaction
    fi
fi

# Cache config, events, routes, and views for production
php artisan optimize:clear
php artisan optimize

exec frankenphp run --config /etc/frankenphp/Caddyfile
