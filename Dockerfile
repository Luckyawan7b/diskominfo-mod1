FROM dunglas/frankenphp:1-php8.3-bookworm AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates unzip git \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions pdo_mysql zip gd intl bcmath opcache exif

FROM php-base AS vendor

WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-autoloader --no-scripts

FROM node:22-bookworm-slim AS assets

WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY app ./app
COPY resources ./resources
COPY public ./public
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN mkdir -p storage/framework/views && npm run build

FROM php-base AS app

WORKDIR /app

COPY docker/php.ini /usr/local/etc/php/conf.d/99-sitera.ini
COPY docker/Caddyfile /etc/caddy/Caddyfile

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN composer dump-autoload --optimize --no-dev --no-interaction --no-scripts \
    && rm -f /usr/bin/composer \
    && php artisan package:discover --ansi \
    && mkdir -p storage/app/public storage/app/private/tmp_exports storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
