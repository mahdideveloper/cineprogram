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

# Redis through the pure-PHP client (no pecl download needed)
grep -q '^REDIS_CLIENT=' "$ENV" && sed -i 's#^REDIS_CLIENT=.*#REDIS_CLIENT=predis#' "$ENV" || echo 'REDIS_CLIENT=predis' >> "$ENV"

# Prebuilt vendor/ + public/build for this exact commit (built on GitHub, so the server needs no
# composer/npm access abroad). Override with BUNDLE_URL=... if GitHub releases are unreachable.
SHA=$(git rev-parse --short=12 HEAD)
BUNDLE_URL=${BUNDLE_URL:-https://github.com/mahdideveloper/cineprogram/releases/download/bundle-$SHA/bundle.tar.gz}
echo "Downloading bundle for $SHA…"
TMP=$(mktemp)
if ! curl -fL --retry 3 -o "$TMP" "$BUNDLE_URL"; then
  echo "Bundle for commit $SHA not available yet ($BUNDLE_URL). Wait a few minutes and run again."; rm -f "$TMP"; exit 1
fi
rm -rf backend/vendor backend/public/build
tar -xzf "$TMP" -C backend && rm -f "$TMP"
test -f backend/vendor/autoload.php && test -f backend/public/build/manifest.json

C="docker compose -f deploy/server/compose.yml --env-file $ENV"
$C build app
$C up -d
# The entrypoint migrates and caches first, then starts php-fpm: wait for php-fpm so the schema is ready.
echo "Waiting for app (migrations)…"; for i in $(seq 1 100); do $C exec -T app pgrep -x php-fpm >/dev/null 2>&1 && break; sleep 3; done
$C exec -T app pgrep -x php-fpm >/dev/null || { $C logs --tail=60 app; echo "App did not start — see log above."; exit 1; }
$C exec -T app php artisan db:seed --force      # plans + super admin (no demo data in production)
$C exec -T app php artisan queue:restart || true
$C ps
echo
echo "Inside test (should print 200):"
docker run --rm --network web curlimages/curl:8.10.1 -s -o /dev/null -w '%{http_code}\n' -H "Host: $DOMAIN" http://cineprogram-nginx/login
