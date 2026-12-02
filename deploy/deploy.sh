#!/usr/bin/env bash
# Pull the latest code and (re)start the stack. --first also generates the key, creates the
# MinIO bucket and seeds plans + the super admin.
set -euo pipefail
cd "$(dirname "$0")/.."
COMPOSE="docker compose -f deploy/docker-compose.prod.yml --env-file backend/.env"

git pull --ff-only
$COMPOSE build app
$COMPOSE up -d --remove-orphans

if [ "${1:-}" = "--first" ]; then
  grep -q '^APP_KEY=base64' backend/.env || { KEY=$($COMPOSE exec -T app php artisan key:generate --show); sed -i "s#^APP_KEY=.*#APP_KEY=$KEY#" backend/.env; $COMPOSE up -d --force-recreate; }
  $COMPOSE exec -T minio sh -c 'mc alias set local http://127.0.0.1:9000 "$MINIO_ROOT_USER" "$MINIO_ROOT_PASSWORD" && mc mb -p local/cineprogram' || true
  $COMPOSE exec -T app php artisan db:seed --class=PlanSeeder --force
  $COMPOSE exec -T app php artisan db:seed --force
fi

$COMPOSE exec -T app php artisan queue:restart
$COMPOSE exec -T nginx nginx -s reload || true
docker image prune -f >/dev/null
echo "Deployed $(git rev-parse --short HEAD)"
