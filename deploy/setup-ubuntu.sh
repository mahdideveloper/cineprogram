#!/usr/bin/env bash
# One-time setup of a fresh Ubuntu 24.04 server for Cineprogram.
#   sudo bash deploy/setup-ubuntu.sh cineprogram.ir admin@example.com
# Then: edit /opt/cineprogram/backend/.env and run deploy/deploy.sh
set -euo pipefail
DOMAIN="${1:-cineprogram.ir}"
EMAIL="${2:?usage: setup-ubuntu.sh <domain> <letsencrypt-email>}"
APP_DIR=/opt/cineprogram
REPO="${REPO:-https://github.com/mahdideveloper/cineprogram.git}"
BRANCH="${BRANCH:-claude/project-thread-fcbfxh}"

echo "==> Packages, firewall, swap"
apt-get update -y
apt-get install -y ca-certificates curl git ufw fail2ban unattended-upgrades certbot
ufw allow OpenSSH && ufw allow 80/tcp && ufw allow 443/tcp && ufw --force enable
if ! swapon --show | grep -q swap; then fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile && echo '/swapfile none swap sw 0 0' >> /etc/fstab; fi
timedatectl set-timezone Asia/Tehran

echo "==> Docker"
if ! command -v docker >/dev/null; then
  install -m 0755 -d /etc/apt/keyrings
  curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
  echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable" > /etc/apt/sources.list.d/docker.list
  apt-get update -y && apt-get install -y docker-ce docker-ce-cli containerd.io docker-compose-plugin
fi

echo "==> Code"
if [ ! -d "$APP_DIR/.git" ]; then git clone --branch "$BRANCH" "$REPO" "$APP_DIR"; fi
cd "$APP_DIR"
if [ ! -f backend/.env ]; then
  cp backend/.env.example backend/.env
  sed -i "s#^APP_ENV=.*#APP_ENV=production#; s#^APP_DEBUG=.*#APP_DEBUG=false#; s#^APP_URL=.*#APP_URL=https://$DOMAIN#" backend/.env
  sed -i "s#^SESSION_DOMAIN=.*#SESSION_DOMAIN=.$DOMAIN#; s#^SESSION_DRIVER=.*#SESSION_DRIVER=redis#; s#^QUEUE_CONNECTION=.*#QUEUE_CONNECTION=redis#; s#^CACHE_STORE=.*#CACHE_STORE=redis#" backend/.env
  sed -i "s#^DB_USERNAME=.*#DB_USERNAME=cineprogram#; s#^DB_PASSWORD=.*#DB_PASSWORD=$(openssl rand -hex 16)#" backend/.env
  echo "DB_ROOT_PASSWORD=$(openssl rand -hex 16)" >> backend/.env
  sed -i "s#^BROADCAST_CONNECTION=.*#BROADCAST_CONNECTION=reverb#; s#^REVERB_HOST=.*#REVERB_HOST=$DOMAIN#; s#^REVERB_PORT=.*#REVERB_PORT=443#; s#^REVERB_SCHEME=.*#REVERB_SCHEME=https#" backend/.env
  sed -i "s#^REVERB_APP_KEY=.*#REVERB_APP_KEY=$(openssl rand -hex 16)#; s#^REVERB_APP_SECRET=.*#REVERB_APP_SECRET=$(openssl rand -hex 24)#" backend/.env
  sed -i "s#^MEDIA_DISK=.*#MEDIA_DISK=s3#; s#^EXPORT_DISK=.*#EXPORT_DISK=s3#; s#^AWS_ACCESS_KEY_ID=.*#AWS_ACCESS_KEY_ID=cineprogram#; s#^AWS_SECRET_ACCESS_KEY=.*#AWS_SECRET_ACCESS_KEY=$(openssl rand -hex 20)#" backend/.env
  sed -i "s#^LOG_LEVEL=.*#LOG_LEVEL=warning#; s#^SMS_DRIVER=.*#SMS_DRIVER=smsir#; s#^PAYMENT_DRIVER=.*#PAYMENT_DRIVER=zibal#; s#^PUSH_DRIVER=.*#PUSH_DRIVER=expo#" backend/.env
  echo "!! Fill in SMSIR_*, ZIBAL_MERCHANT and SUPER_ADMIN_PHONE in $APP_DIR/backend/.env"
fi

echo "==> TLS (wildcard needs a DNS TXT record: certbot will ask for it)"
mkdir -p /var/www/certbot
if [ ! -d "/etc/letsencrypt/live/$DOMAIN" ]; then
  certbot certonly --manual --preferred-challenges dns -d "$DOMAIN" -d "*.$DOMAIN" --agree-tos -m "$EMAIL" --no-eff-email
fi
echo "0 4 * * 1 root certbot renew --quiet && docker compose -f $APP_DIR/deploy/docker-compose.prod.yml exec nginx nginx -s reload" > /etc/cron.d/cineprogram-certbot

echo "==> Done. Next: nano $APP_DIR/backend/.env  then  bash $APP_DIR/deploy/deploy.sh --first"
