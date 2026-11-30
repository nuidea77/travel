#!/usr/bin/env bash
#
# Deploy / update the site. Run from the app directory after every push:
#
#   cd /var/www/mmongolia && sudo bash deploy/deploy.sh
#
# Pulls the branch, installs dependencies, builds the frontend, migrates
# the database and refreshes Laravel's caches, with a short maintenance
# window. Safe to run repeatedly.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BRANCH="${BRANCH:-$(git -C "$APP_DIR" rev-parse --abbrev-ref HEAD)}"
# the PHP-FPM service matching the php binary in use (php8.3-fpm, php8.4-fpm, ...)
PHP_FPM="${PHP_FPM:-php$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')-fpm}"
WEB_USER="${WEB_USER:-www-data}"
SKIP_PULL="${SKIP_PULL:-0}"

cd "$APP_DIR"
step() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }

[ -f .env ] || { echo "Missing $APP_DIR/.env — run deploy/server-setup.sh first." >&2; exit 1; }

step "Maintenance mode on"
php artisan down --retry=15 || true
trap 'php artisan up >/dev/null 2>&1 || true' EXIT

if [ "$SKIP_PULL" != "1" ]; then
  step "Pulling $BRANCH"
  git fetch --prune origin "$BRANCH"
  git checkout "$BRANCH"
  git reset --hard "origin/$BRANCH"
fi

step "PHP dependencies"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress

step "Frontend build"
npm ci --no-audit --no-fund
npm run build

step "Database backup (before migrating)"
bash "$APP_DIR/deploy/backup.sh" pre-deploy

step "Database migrations"
# --isolated: a lock, so two deploys can never migrate at the same time.
# The lock uses the file cache: the database cache table may not exist yet.
php artisan config:clear >/dev/null
env CACHE_STORE=file php artisan migrate --force --isolated

step "Caches"
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

step "Permissions"
chown -R "$WEB_USER":"$WEB_USER" storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
chmod 640 .env && chown "$(stat -c %U .)":"$WEB_USER" .env

step "Reload PHP (clears opcache)"
systemctl reload "$PHP_FPM" 2>/dev/null || service "$PHP_FPM" reload 2>/dev/null || true

step "Maintenance mode off"
php artisan up
trap - EXIT

printf '\n\033[1;32mDeployed %s (%s)\033[0m\n' "$BRANCH" "$(git rev-parse --short HEAD)"
