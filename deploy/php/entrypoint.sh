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

exec "$@"
