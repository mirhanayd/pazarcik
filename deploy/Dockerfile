FROM dunglas/frankenphp:1-php8.4 AS base
RUN install-php-extensions pdo_pgsql pgsql gd intl zip bcmath exif pcntl opcache
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1
WORKDIR /app

FROM base AS vendor
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json* ./
RUN if [ -f package-lock.json ]; then npm ci --no-audit --no-fund; else npm install --no-audit --no-fund; fi
COPY tsconfig.json vite.config.ts ./
COPY resources ./resources
RUN npm run build

FROM base AS app
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
COPY deploy/php.ini /usr/local/etc/php/conf.d/zz-pazarcik.ini
COPY deploy/Caddyfile /etc/pazarcik/Caddyfile
COPY deploy/docker-entrypoint.sh /usr/local/bin/pazarcik-entrypoint
RUN rm -f .env bootstrap/cache/*.php \
    && mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && composer dump-autoload --optimize --no-dev --no-scripts \
    && export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)" \
    && php artisan package:discover --ansi \
    && php artisan filament:assets \
    && php artisan storage:link --force \
    && rm -f storage/logs/*.log \
    && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chmod +x /usr/local/bin/pazarcik-entrypoint
USER www-data
ENTRYPOINT ["pazarcik-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/pazarcik/Caddyfile"]
