# syntax=docker/dockerfile:1

FROM php:8.3-fpm-bookworm AS php-base
RUN apt-get update && apt-get install -y --no-install-recommends \
        curl \
        mariadb-client \
        netcat-openbsd \
        unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions \
        pdo_mysql \
        gd \
        zip \
        mbstring \
        exif \
        pcntl \
        bcmath \
        intl \
        opcache

FROM php-base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js tailwind.config.js ./
COPY resources ./resources
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination ./vendor/laravel/framework/src/Illuminate/Pagination
RUN mkdir -p storage/framework/views && npm run build

FROM php-base AS app
WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . ./
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

COPY deployment/docker/php/uploads.ini /usr/local/etc/php/conf.d/99-repository.ini
COPY deployment/docker/php/zz-custom-fpm.conf /usr/local/etc/php-fpm.d/zz-custom-fpm.conf
COPY deployment/docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

FROM nginx:1.27-alpine AS web
WORKDIR /var/www/html
COPY public/favicon.ico public/index.php public/robots.txt ./public/
COPY --from=assets /app/public/build ./public/build
COPY deployment/docker/nginx/default.conf /etc/nginx/conf.d/default.conf
