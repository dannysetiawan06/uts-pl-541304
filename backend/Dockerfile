FROM dunglas/frankenphp:1-php8.4-alpine AS runner

RUN apk add --no-cache curl \
    && install-php-extensions pdo_pgsql pgsql pcntl redis

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

ENV SERVER_NAME=":8000"
ENV FRANKENPHP_CONFIG="root ./public"

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-autoloader --no-scripts --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev

RUN mkdir -p /app/storage/logs /app/storage/framework/cache /app/storage/framework/sessions /app/storage/framework/views /app/bootstrap/cache \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

COPY Caddyfile /etc/caddy/Caddyfile

EXPOSE 8000

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
