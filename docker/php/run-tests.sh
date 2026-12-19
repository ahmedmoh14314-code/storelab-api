#!/bin/sh
# Runs the PHPUnit suite against the isolated test database only.
set -eu

APP_DATABASE="${DB_DATABASE:-}"

export DB_DATABASE="${DB_TEST_DATABASE:?DB_TEST_DATABASE is required}"
export DB_USERNAME="${DB_TEST_USERNAME:?DB_TEST_USERNAME is required}"
export DB_PASSWORD="${DB_TEST_PASSWORD:?DB_TEST_PASSWORD is required}"

# Tests use RefreshDatabase, so refuse to run against the application database.
if [ "$DB_DATABASE" = "$APP_DATABASE" ]; then
    echo "Refusing to run tests: DB_TEST_DATABASE equals the application database." >&2
    exit 1
fi

php artisan config:clear --no-interaction
# PHPUnit directly: "artisan test" expects a .env file, which is never baked into the image.
exec vendor/bin/phpunit "$@"
