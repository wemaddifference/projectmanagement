#!/bin/sh
# Demo entrypoint: fresh SQLite database with sample data on every start.
set -e
cd /app
cp .env.example .env
sed -i 's/^APP_ENV=.*/APP_ENV=production/; s/^APP_DEBUG=.*/APP_DEBUG=false/' .env
if [ -n "$APP_KEY" ]; then
  sed -i "s|^APP_KEY=.*|APP_KEY=$APP_KEY|" .env
else
  php artisan key:generate --force
fi
mkdir -p database storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite
php artisan migrate:fresh --seed --force
php artisan storage:link >/dev/null 2>&1 || true
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
