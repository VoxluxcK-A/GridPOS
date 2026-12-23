# syntax=docker/dockerfile:1

# ---------- 1. base: PHP-FPM plus ekstensi PostgreSQL ----------
FROM php:8.5-fpm AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libonig-dev \
    && docker-php-ext-install pdo pdo_pgsql pgsql mbstring \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

# ---------- 2. vendor: dependency PHP buat production ----------
FROM composer:2 AS vendor
WORKDIR /app
COPY be/composer.json be/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY be/ ./
RUN composer dump-autoload --optimize --no-dev --no-scripts

# ---------- 3. assets: build frontend Vue (Vite) ----------
FROM node:22-alpine AS assets
WORKDIR /app
COPY fe/package.json fe/package-lock.json ./
RUN npm ci
COPY fe/ ./
RUN npm run build

# ---------- 4. dev: buat laptop ----------
FROM base AS dev
RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Kode tidak disalin. Folder proyek di-mount lewat compose.dev.yml.

# ---------- 5. app: PHP-FPM buat production ----------
FROM base AS app
RUN { echo 'opcache.enable=1'; echo 'opcache.validate_timestamps=0'; } > /usr/local/etc/php/conf.d/opcache-prod.ini
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/dist /var/www/html/public
RUN php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /usr/local/var/run \
    && chown -R www-data:www-data storage bootstrap/cache /usr/local/var/run
USER www-data

# ---------- 6. web: Nginx buat production ----------
FROM nginx:1.27-alpine AS web
COPY docker/nginx/prod.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
