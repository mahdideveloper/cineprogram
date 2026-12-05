#!/usr/bin/env bash
# Installs or updates Cineprogram on the shared server WITHOUT touching other stacks.
# Only creates/changes: /srv/sites/cineprogram, compose project "cineprogram",
# containers cineprogram-*, network cineprogram_internal, volumes cineprogram_*.
set -euo pipefail
DIR=/srv/sites/cineprogram/app
REPO=https://github.com/mahdideveloper/cineprogram.git
BRANCH=claude/project-thread-fcbfxh
DOMAIN=${DOMAIN:-cineprogram.ir}

docker network inspect web >/dev/null 2>&1 || { echo "Docker network 'web' (Caddy) not found — stopping, nothing changed."; exit 1; }

if [ -d "$DIR/.git" ]; then git -C "$DIR" pull --ff-only; else mkdir -p "$(dirname "$DIR")" && git clone -b "$BRANCH" "$REPO" "$DIR"; fi
cd "$DIR"

ENV=backend/.env
if [ ! -f "$ENV" ]; then
  cp backend/.env.example "$ENV"
  set_env() { if grep -q "^$1=" "$ENV"; then sed -i "s#^$1=.*#$1=$2#" "$ENV"; else echo "$1=$2" >> "$ENV"; fi; }
  set_env APP_ENV production;            set_env APP_DEBUG false
  set_env APP_KEY "base64:$(openssl rand -base64 32)"
  set_env APP_URL "https://$DOMAIN";     set_env LOG_LEVEL warning
  set_env CENTRAL_DOMAINS "$DOMAIN,www.$DOMAIN,cineprogram.com,www.cineprogram.com"
  set_env DB_HOST mysql;  set_env DB_DATABASE cineprogram; set_env DB_USERNAME cineprogram
  set_env DB_PASSWORD "$(openssl rand -hex 16)"; set_env DB_ROOT_PASSWORD "$(openssl rand -hex 16)"
  set_env REDIS_HOST redis; set_env SESSION_DRIVER redis; set_env QUEUE_CONNECTION redis; set_env CACHE_STORE redis
  set_env SESSION_SECURE_COOKIE true
  set_env BROADCAST_CONNECTION log      # chat/live map use polling until Reverb is enabled
  set_env MEDIA_DISK local; set_env EXPORT_DISK local; set_env AVATAR_DISK public
  set_env SMS_DRIVER log; set_env PAYMENT_DRIVER fake; set_env PUSH_DRIVER log
  set_env SUPER_ADMIN_PHONE "${SUPER_ADMIN_PHONE:-09129999999}"
  chmod 600 "$ENV"
  echo "Created $ENV with random secrets."
fi

C="docker compose -f deploy/server/compose.yml --env-file $ENV"
$C build app
$C up -d
echo "Waiting for app…"; for i in $(seq 1 60); do $C exec -T app php artisan --version >/dev/null 2>&1 && break; sleep 3; done
$C exec -T app php artisan db:seed --force      # plans + super admin (no demo data in production)
$C exec -T app php artisan queue:restart || true
$C ps
echo
echo "Inside test (should print 200):"
docker run --rm --network web curlimages/curl:8.10.1 -s -o /dev/null -w '%{http_code}\n' -H "Host: $DOMAIN" http://cineprogram-nginx/login
