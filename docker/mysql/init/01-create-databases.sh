#!/bin/bash
# Runs once, when the MySQL data volume is first created.
# Creates the application database and a separate test database, each with its own
# least-privilege user, so automated tests can never touch application data.
set -eo pipefail

: "${DB_DATABASE:?DB_DATABASE is required}"
: "${DB_USERNAME:?DB_USERNAME is required}"
: "${DB_PASSWORD:?DB_PASSWORD is required}"
: "${DB_TEST_DATABASE:?DB_TEST_DATABASE is required}"
: "${DB_TEST_USERNAME:?DB_TEST_USERNAME is required}"
: "${DB_TEST_PASSWORD:?DB_TEST_PASSWORD is required}"

# During initialisation the server listens on the local socket only; the image
# entrypoint exports the (random) root password for init scripts.
MYSQL_PWD="${MYSQL_ROOT_PASSWORD:?}" mysql --protocol=socket -uroot <<EOSQL
CREATE DATABASE IF NOT EXISTS \`${DB_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USERNAME}'@'%' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_DATABASE}\`.* TO '${DB_USERNAME}'@'%';

CREATE DATABASE IF NOT EXISTS \`${DB_TEST_DATABASE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_TEST_USERNAME}'@'%' IDENTIFIED BY '${DB_TEST_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_TEST_DATABASE}\`.* TO '${DB_TEST_USERNAME}'@'%';

FLUSH PRIVILEGES;
EOSQL

echo "StoreLab: created databases '${DB_DATABASE}' and '${DB_TEST_DATABASE}'."
