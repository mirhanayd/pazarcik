#!/bin/sh
set -e

cd /app

php artisan config:cache --no-interaction > /dev/null
php artisan route:cache --no-interaction > /dev/null 2>&1 || echo "[pazarcik] route cache skipped"
php artisan view:cache --no-interaction > /dev/null 2>&1 || echo "[pazarcik] view cache skipped"
php artisan event:cache --no-interaction > /dev/null 2>&1 || true

exec "$@"
