# Development image for the Service Ride API (Laravel 13).
# PHP 8.4 is required: composer.lock pins packages (symfony/http-foundation 8.x,
# phpunit 13.x) that need PHP >= 8.4.1.
# The source code is bind-mounted by docker-compose.yml, so this image only
# carries the PHP runtime, extensions and Composer.
FROM php:8.4-cli

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions pdo_pgsql pgsql bcmath intl zip pcntl gd redis sockets \
    && apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

EXPOSE 8000
