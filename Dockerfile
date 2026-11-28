# ---------- Stage 1: build frontend assets ----------
FROM node:22-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci

# Tailwind scans the project for class names, so copy the full source
COPY . .
RUN npm run build


# ---------- Stage 2: PHP application ----------
FROM serversideup/php:8.4-fpm-nginx

# Production PHP settings (serversideup reads these env vars)
ENV PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=20M \
    PHP_POST_MAX_SIZE=100M \
    PHP_MEMORY_LIMIT=256M \
    PHP_MAX_EXECUTION_TIME=120

USER root
WORKDIR /var/www/html

# Install PHP dependencies first (better layer caching)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Copy the application source
COPY . .

# Copy the compiled Vite assets from stage 1
COPY --from=assets /app/public ./public

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/app/private storage/app/public \
       storage/framework/cache storage/framework/sessions storage/framework/views \
       storage/logs bootstrap/cache \
    && chown -R www-data:www-data /var/www/html

USER www-data

# serversideup fpm-nginx listens on 8080
EXPOSE 8080
