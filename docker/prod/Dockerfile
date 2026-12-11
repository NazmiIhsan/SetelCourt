# syntax=docker/dockerfile:1

# ---------- 1. base: PHP-FPM + the extensions SetelCourt needs ----------
FROM php:8.4-fpm-bookworm AS base
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql redis pcntl opcache \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /var/www/html

# ---------- 2. vendor: PHP packages (no dev packages like phpunit) ----------
FROM base AS vendor
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ---------- 3. assets: build CSS/JS with Vite ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
# Tailwind scans Laravel's pagination views inside vendor/, so bring vendor in
COPY --from=vendor /var/www/html/vendor ./vendor
RUN npm run build

# ---------- 4. app: what runs on the server (website, queue, scheduler) ----------
FROM base AS app
COPY docker/prod/php.ini "$PHP_INI_DIR/conf.d/zz-setelcourt.ini"
COPY . .
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
RUN mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views \
 && php artisan package:discover --ansi \
 && chown -R www-data:www-data storage bootstrap/cache
COPY docker/prod/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint
ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ---------- 5. web: nginx serves files and passes PHP to the app ----------
FROM nginx:1.27-alpine AS web
COPY docker/prod/nginx.conf.template /etc/nginx/templates/default.conf.template
COPY public /var/www/html/public
COPY --from=assets /app/public/build /var/www/html/public/build