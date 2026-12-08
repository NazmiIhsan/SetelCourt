#!/bin/sh
set -e
cd /var/www/html

# Only the web container prepares the app; workers wait for it to be healthy.
if [ "$1" = "apache2-foreground" ]; then
    [ -f vendor/autoload.php ] || composer install --no-interaction
    [ -f .env ] || cp .env.example .env
    grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force
    php artisan migrate --force --seed
fi

exec "$@"
