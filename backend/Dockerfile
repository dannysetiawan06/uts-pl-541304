# Stage 1: Builder (Composer dependencies)
FROM dunglas/frankenphp:1.4.4-php8.4.4-alpine AS builder

COPY --from=composer:2.8.9 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-autoloader --no-scripts --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev

# Stage 2: Hardened Non-Root Runtime
FROM dunglas/frankenphp:1.4.4-php8.4.4-alpine AS runner

RUN apk add --no-cache curl \
    && install-php-extensions pdo_pgsql pgsql pcntl redis \
    && adduser -D -u 1000 appuser

WORKDIR /app

ENV SERVER_NAME=":8000"
ENV FRANKENPHP_CONFIG="root ./public"
ENV XDG_CONFIG_HOME="/tmp/caddy-config"
ENV XDG_DATA_HOME="/tmp/caddy-data"

COPY --from=builder --chown=appuser:appuser /app /app
COPY --chown=appuser:appuser Caddyfile /etc/caddy/Caddyfile

RUN mkdir -p /app/storage/logs /app/storage/framework/cache /app/storage/framework/sessions /app/storage/framework/views /app/bootstrap/cache /tmp/caddy-config /tmp/caddy-data \
    && chown -R appuser:appuser /app/storage /app/bootstrap/cache /tmp/caddy-config /tmp/caddy-data \
    && chmod -R 775 /app/storage /app/bootstrap/cache

USER appuser

EXPOSE 8000

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
