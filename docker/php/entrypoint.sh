#!/bin/sh
# Prepares Laravel before starting PHP-FPM. Other commands (artisan, sh) run unchanged.
set -e

if [ "$1" = "php-fpm" ]; then
    if [ -z "${APP_KEY:-}" ]; then
        echo "APP_KEY is not set. Generate one and put it in .env.docker (see README)." >&2
        exit 1
    fi

    # Migrations only add pending changes; they never drop data.
    if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
        php artisan migrate --force --no-interaction
    fi

    # Cache config, routes, events and views using the runtime environment.
    php artisan optimize --no-interaction
fi

exec "$@"
