#!/bin/bash
# Connect the site to its email account. Run once:  bash setup-mail.sh
set -e
cd "$(dirname "$0")"
PHP=/opt/alt/php83/usr/bin/php

read -r -p "Email address you created (example: hello@gofounda.com): " MUSER
read -r -s -p "That email's password (typing hidden): " MPASS; echo
read -r -p "Mail server [press Enter for mail.gofounda.com]: " MHOST
MHOST=${MHOST:-mail.gofounda.com}

q() { printf "%s" "${1//\'/\\\'}"; }
set_env() {  # set_env KEY VALUE(raw, already quoted if needed)
  grep -v "^$1=" .env > .env.tmp || true
  printf '%s=%s\n' "$1" "$2" >> .env.tmp
  mv .env.tmp .env
}
set_env MAIL_MAILER smtp
set_env MAIL_HOST "$MHOST"
set_env MAIL_PORT 465
set_env MAIL_SCHEME smtps
set_env MAIL_USERNAME "'$(q "$MUSER")'"
set_env MAIL_PASSWORD "'$(q "$MPASS")'"
set_env MAIL_FROM_ADDRESS "\"$MUSER\""
set_env MAIL_FROM_NAME "\"GoFounda\""
chmod 600 .env
$PHP artisan config:cache >/dev/null

echo "== Sending a test email to $MUSER =="
$PHP artisan tinker --execute="
try {
  \Illuminate\Support\Facades\Mail::raw('GoFounda test email: mail is working.', fn(\$m) => \$m->to('$MUSER')->subject('GoFounda test'));
  echo 'TEST EMAIL SENT. Check the inbox of $MUSER'.PHP_EOL;
} catch (\Throwable \$e) { echo 'FAILED: '.\$e->getMessage().PHP_EOL; }
"
