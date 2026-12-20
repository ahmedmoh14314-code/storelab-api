# syntax=docker/dockerfile:1

# StoreLab API image.
# Targets:
#   app  - PHP-FPM runtime with production dependencies only (default for compose "app")
#   web  - Nginx serving public/ and proxying PHP requests to "app"
#   test - app + dev dependencies, used to run the PHPUnit suite

ARG PHP_VERSION=8.4

############################
# Base PHP runtime
############################
FROM php:${PHP_VERSION}-fpm-alpine AS base

# Official helper for compiling PHP extensions with their system libraries.
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

# gd: image uploads/validation, pdo_mysql: database, intl/bcmath/zip: Laravel helpers & Composer,
# opcache: production performance, redis: Prometheus metrics storage, fcgi: PHP-FPM health check.
RUN install-php-extensions bcmath gd intl opcache pdo_mysql redis zip \
    && apk add --no-cache fcgi

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/conf.d/storelab.ini "$PHP_INI_DIR/conf.d/zz-storelab.ini"
COPY docker/php/php-fpm.d/storelab.conf /usr/local/etc/php-fpm.d/zz-storelab.conf

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_CACHE_DIR=/tmp/composer-cache

WORKDIR /var/www/html

############################
# Production Composer dependencies (cached separately from source code)
############################
FROM base AS vendor

COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    composer install --no-dev --no-interaction --no-progress --prefer-dist \
        --no-scripts --no-autoloader

############################
# Application runtime (PHP-FPM)
############################
FROM base AS app

COPY --from=vendor /var/www/html/vendor ./vendor
COPY . .

RUN mkdir -p storage/app/public storage/app/private \
        storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/framework/testing storage/logs bootstrap/cache \
    && rm -rf tests phpunit.xml \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && ln -sfn ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

COPY --chmod=0755 docker/php/entrypoint.sh /usr/local/bin/storelab-entrypoint

USER www-data

EXPOSE 9000

HEALTHCHECK --interval=10s --timeout=5s --start-period=30s --retries=5 \
    CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET \
        cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q pong || exit 1

ENTRYPOINT ["storelab-entrypoint"]
CMD ["php-fpm"]

############################
# Test image (adds dev dependencies and the test suite)
############################
FROM app AS test

USER root
COPY tests ./tests
COPY phpunit.xml ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    composer install --no-interaction --no-progress --prefer-dist \
    && chown -R www-data:www-data storage bootstrap/cache
COPY --chmod=0755 docker/php/run-tests.sh /usr/local/bin/storelab-run-tests

USER www-data
HEALTHCHECK NONE
ENTRYPOINT []
CMD ["storelab-run-tests"]

############################
# Web server (Nginx)
############################
FROM nginx:stable-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
RUN ln -sfn ../storage/app/public /var/www/html/public/storage

HEALTHCHECK --interval=10s --timeout=5s --start-period=20s --retries=5 \
    CMD wget -q -O /dev/null http://127.0.0.1/up || exit 1
