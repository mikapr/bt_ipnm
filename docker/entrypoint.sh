#!/bin/sh
set -e
if [ "$1" = "php-fpm" ]; then
  attempts=0
  until php artisan db:show --database=pgsql >/dev/null 2>&1; do
    attempts=$((attempts + 1))
    if [ "$attempts" -ge 30 ]; then
      echo "PostgreSQL did not become available in time" >&2
      exit 1
    fi
    echo "Waiting for PostgreSQL..."
    sleep 2
  done
  php artisan migrate --force
  php artisan config:clear
  php artisan route:cache
fi
exec "$@"
