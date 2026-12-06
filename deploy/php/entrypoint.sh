#!/bin/sh
# Runs once per container start. Only the "app" container (ROLE=app) migrates and caches.
set -e
cd /var/www/html

if [ "${ROLE:-app}" = "app" ]; then
  php artisan storage:link >/dev/null 2>&1 || true
  php artisan migrate --force
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  php artisan event:cache
  # Share the current public/ (incl. new Vite build) with nginx on every deploy.
  if [ -d /srv/public ]; then rm -rf /srv/public/* && cp -a public/. /srv/public/; fi
fi

# Files created by "docker exec ... artisan" run as root; keep storage writable for php-fpm.
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"
