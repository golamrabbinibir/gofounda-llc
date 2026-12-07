#!/bin/bash
# GoFounda live setup. Run once on the server:  bash setup-live.sh
set -e
cd "$(dirname "$0")"
PHP=/opt/alt/php83/usr/bin/php

echo "== GoFounda live setup =="
read -r -s -p "Database password (typing hidden): " DBPASS; echo
read -r -p "Admin email: " AEMAIL
read -r -s -p "Admin password (new, strong, typing hidden): " APASS; echo

q() { printf "%s" "${1//\'/\\\'}"; }   # safe single-quoted value for .env
KEY=$($PHP -r 'echo "base64:".base64_encode(random_bytes(32));')

cat > .env <<ENV
APP_NAME="GoFounda"
SITE_MODE=llc
SITE_NAME="GoFounda"
APP_ENV=production
APP_KEY=$KEY
APP_DEBUG=false
APP_URL=https://gofounda.com
ADMIN_DOMAIN=work.gofounda.com
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12
LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=error
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=payyolst_gofounda
DB_USERNAME=payyolst_gofounda
DB_PASSWORD='$(q "$DBPASS")'
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=file
MAIL_MAILER=log
MAIL_FROM_ADDRESS="hello@gofounda.com"
MAIL_FROM_NAME="GoFounda"
ADMIN_EMAIL='$(q "$AEMAIL")'
ADMIN_PASSWORD='$(q "$APASS")'
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
APP_DEMO=false
ENV
chmod 600 .env

mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache

echo "== Creating database tables =="
$PHP artisan migrate --force --seed
$PHP artisan storage:link 2>/dev/null || true
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache
echo
echo "DONE. Now open https://gofounda.com"
