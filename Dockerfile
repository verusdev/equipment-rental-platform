# syntax=docker/dockerfile:1

# ===== STAGE 1: Composer dependencies =====
FROM composer:2 AS composer

ARG SERVICE_NAME
WORKDIR /app

# Copy only composer files first for layer caching
COPY services/${SERVICE_NAME}/composer.json ./
COPY services/${SERVICE_NAME}/composer.lock* ./

# Install production dependencies
RUN composer install \
    --no-interaction \
    --no-dev \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# ===== STAGE 2: Node.js assets build =====
FROM node:20-alpine AS node

WORKDIR /app

COPY services/${SERVICE_NAME}/package*.json ./
RUN npm ci --only=production 2>/dev/null || true

COPY services/${SERVICE_NAME}/resources ./resources
COPY services/${SERVICE_NAME}/vite.config.* ./ 2>/dev/null || true
RUN npm run build 2>/dev/null || echo "No assets to build"

# ===== STAGE 3: Production image =====
FROM php:8.3-fpm-alpine

ARG SERVICE_NAME
WORKDIR /var/www/html

# Install system dependencies
RUN apk add --no-cache \
    libpq \
    oniguruma \
    libxml2 \
    libzip \
    icu \
    && docker-php-ext-install \
    pdo_pgsql \
    pgsql \
    mbstring \
    xml \
    zip \
    bcmath \
    intl \
    && rm -rf /var/cache/apk/*

# Copy composer dependencies from stage 1
COPY --from=composer /app/vendor ./vendor

# Copy application source
COPY services/${SERVICE_NAME}/ .

# Remove dev dependencies that may have been installed
RUN rm -rf node_modules

# Copy built assets from node stage
COPY --from=node /app/public/build ./public/build 2>/dev/null || true

# Generate app key if not set
RUN php artisan key:generate --no-interaction --force 2>/dev/null || true

# Create required directories
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Set permissions
RUN chown -R www-data:www-data \
    storage \
    bootstrap/cache \
    && chmod -R 755 storage bootstrap/cache

# Health check
HEALTHCHECK --interval=30s --timeout=5s --retries=3 --start-period=10s \
    CMD wget -qO- http://localhost:8000/up || exit 1

EXPOSE 8000

# Non-root user
USER www-data

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
