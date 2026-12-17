# =============================================================================
# Backend Dockerfile — Hardened Multi-Stage FrankenPHP (PHP 8.4 Alpine)
# Stage 1 (vendor)  : Install production Composer dependencies
# Stage 2 (runtime) : Minimal runtime without git/unzip/composer, non-root USER
# =============================================================================

# ── Stage 1: Dependency Builder ───────────────────────────────────────────────
FROM dunglas/frankenphp:1.14.1-php8.4-alpine AS vendor

WORKDIR /app

RUN apk add --no-cache git unzip \
    && install-php-extensions intl zip bcmath pdo_mysql

COPY --from=composer:2.8.12 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
        --no-dev \
        --optimize-autoloader \
        --no-scripts \
        --no-interaction \
        --prefer-dist

# ── Stage 2: Hardened Runtime ─────────────────────────────────────────────────
FROM dunglas/frankenphp:1.14.1-php8.4-alpine AS runtime

LABEL maintainer="Plant Collection API"
LABEL description="Laravel 13 API served by FrankenPHP (PHP 8.4, hardened non-root)"

WORKDIR /app

# Upgrade OS packages to patch known CVEs, then install only minimal runtime utilities
RUN apk upgrade --no-cache \
    && apk add --no-cache \
        curl \
        netcat-openbsd \
    && install-php-extensions \
        pdo_mysql \
        intl \
        zip \
        opcache \
        pcntl \
        bcmath \
    && mkdir -p /data/caddy /config/caddy /app/storage/framework/cache \
        /app/storage/framework/sessions /app/storage/framework/views \
        /app/storage/logs /app/bootstrap/cache \
    && chown -R www-data:www-data /app /data/caddy /config/caddy

# Copy vendor and application code directly with non-root ownership
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data . .

# Create blank .env owned by www-data for artisan runtime compatibility
RUN touch /app/.env \
    && chown -R www-data:www-data /app/.env /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# Entrypoint script (readable & executable by non-root user)
COPY --chown=www-data:www-data --chmod=755 docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

USER www-data

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
