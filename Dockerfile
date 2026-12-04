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

# App lives in /var/www/eia inside the container (isolated from the host and other apps).
# APP_BASE_DIR tells the Laravel startup automations where the app is;
# NGINX_WEBROOT points Nginx at Laravel's public folder.
# The PHP_* values are production settings read by the serversideup image.
ENV APP_BASE_DIR=/var/www/eia \
    NGINX_WEBROOT=/var/www/eia/public \
    PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=20M \
    PHP_POST_MAX_SIZE=100M \
    PHP_MEMORY_LIMIT=256M \
    PHP_MAX_EXECUTION_TIME=120

USER root
WORKDIR /var/www/eia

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
    && chown -R www-data:www-data /var/www/eia

USER www-data

# serversideup fpm-nginx listens on 8080
EXPOSE 8080

# Laravel's built-in /up route: Dokploy (Docker Swarm) waits for "healthy" before
# switching traffic, giving zero-downtime deploys and auto-restart on failure.
HEALTHCHECK --interval=30s --timeout=10s --start-period=60s --retries=3 \
    CMD curl -fsS http://localhost:8080/up || exit 1
