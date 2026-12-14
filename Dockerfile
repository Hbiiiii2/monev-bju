# syntax=docker/dockerfile:1
# Multi-stage production build for Laravel 13 + Inertia 3 + Vue 3.
# Stage 1 compiles PHP vendor (--no-dev) + Vite/Wayfinder assets.
# Stage 2 (runtime) runs PHP 8.4-FPM + phpredis (also used by worker/scheduler).
# Stage 3 (nginx) serves static assets and proxies PHP requests to app:9000.

############################################
# Stage 1 – build (PHP + Node together)
############################################
FROM php:8.4-cli-bookworm AS build

COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip curl ca-certificates gnupg \
 && install-php-extensions pdo_mysql bcmath intl zip gd exif pcntl opcache redis @composer \
 && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
 && apt-get install -y --no-install-recommends nodejs \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

RUN cp .env.example .env \
 && composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --classmap-authoritative \
 && php artisan key:generate \
 && php artisan storage:link --force \
 && npm run build \
 && rm -f .env \
 && rm -rf node_modules tests

############################################
# Stage 2 – runtime (PHP-FPM)
############################################
FROM php:8.4-fpm-bookworm AS runtime

COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql bcmath intl zip gd exif pcntl opcache redis

RUN apt-get update \
 && apt-get install -y --no-install-recommends libfcgi-bin \
 && rm -rf /var/lib/apt/lists/*

COPY scripts/docker/php.ini /usr/local/etc/php/conf.d/zz-production.ini
COPY scripts/docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-pool.conf
COPY scripts/docker/entrypoint.sh /entrypoint.sh
RUN sed -i 's/\r$//' /entrypoint.sh && chmod +x /entrypoint.sh

WORKDIR /app

COPY --from=build --chown=www-data:www-data /app /app
RUN chmod -R 775 storage bootstrap/cache

ENV APP_ENV=production \
    CONTAINER_ROLE=app

EXPOSE 9000

ENTRYPOINT ["/entrypoint.sh"]

############################################
# Stage 3 – web server (Nginx)
############################################
FROM nginx:1.27-alpine AS nginx

COPY --from=build /app/public /app/public
RUN ln -sfn /app/storage/app/public /app/public/storage

COPY scripts/docker/nginx.conf /etc/nginx/conf.d/default.conf

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -qO- http://127.0.0.1:8080/up >/dev/null || exit 1
