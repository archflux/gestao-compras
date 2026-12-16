#!/bin/sh
set -e

if [ "$1" = "php-fpm" ]; then
    [ -f .env ] || cp .env.example .env
    composer install --no-interaction --prefer-dist
    grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
    php artisan migrate --force
    php artisan db:seed --force
    chown -R www-data:www-data storage bootstrap/cache
fi

exec "$@"
