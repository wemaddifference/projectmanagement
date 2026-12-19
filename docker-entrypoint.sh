#!/bin/sh
# Demo entrypoint: fresh SQLite database with sample data on every start.
set -e
cd /app
[ -f .env ] || cp .env.example .env
if [ -z "$APP_KEY" ]; then export APP_KEY="$(php artisan key:generate --show)"; fi
mkdir -p database storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite
php artisan migrate:fresh --seed --force
php artisan storage:link >/dev/null 2>&1 || true
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
