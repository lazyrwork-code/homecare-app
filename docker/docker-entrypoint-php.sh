#!/bin/sh
set -e

# If DB envs not set, skip waiting
if [ -n "127.0.0.1" ]; then
  echo "Waiting for DB 127.0.0.1:3306..."
  retry=0
  until nc -z "127.0.0.1" "3306" || [ $retry -eq 30 ]; do
    echo "Waiting for database..."
    retry=$((retry+1))
    sleep 1
  done

  if [ $retry -ge 30 ]; then
    echo "WARNING: DB did not become ready after 30s — continuing (you may want to fail instead)."
  else
    echo "DB is reachable."
  fi
fi

# Optimizing laravel
echo "Optimizing Laravel for Production..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ensure APP_KEY exists
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "base64:" ]; then
  echo "Generating APP_KEY..."
  php artisan key:generate --ansi --force || true
fi

# Ensure storage symlink exists
if [ ! -L public/storage ]; then
  echo "Creating storage symlink..."
  php artisan storage:link --force || true
fi

# Clear old caches and rebuild (safe now; will run even if DB not fully ready)
php artisan config:clear || true
php artisan cache:clear || true
php artisan config:cache || true

# Run migrations if MIGRATE=true
if [ "${MIGRATE:-true}" = "true" ]; then
    echo "Running migrations..."
    php artisan migrate --force || true
fi

if [ "${MIGRATE_SEED:-false}" = "true" ]; then
    echo "Seeding DB..."
    php artisan db:seed --force || true
fi

# if [ "${NPM_BUILD:-false}" = "true" ]; then
#     echo "Build NPM Assets..."
#     npm run build || true
# fi

# Ensure permissions (optional)
chown -R www-data:www-data storage bootstrap/cache public/storage || true

# Launch php-fpm (PID 1)
# This allows the container to run WHATEVER command is passed to it 
# (like the queue worker), falling back to php-fpm if nothing is provided.
if [ $# -gt 0 ]; then
  exec "$@"
else
  exec php-fpm
fi