#!/usr/bin/env bash
#
# One-time setup of a fresh Ubuntu 22.04 / 24.04 server for the site.
#
#   sudo bash server-setup.sh mmongolia.com you@example.com
#
# Arguments: domain (without www) and an email for Let's Encrypt.
# Optional env: REPO (git URL), BRANCH, APP_DIR, SKIP_SSL=1 (when DNS
# does not point at the server yet; run certbot later).
#
# Installs nginx, PHP 8.3+ FPM, MySQL, Node 22 and Composer; creates the
# database with a random password; clones the code; writes .env; seeds
# the content and the first admin; configures nginx + HTTPS + firewall;
# then runs deploy/deploy.sh. Safe to re-run.
set -euo pipefail

DOMAIN="${1:-}"
LE_EMAIL="${2:-}"
REPO="${REPO:-https://github.com/nuidea77/travel.git}"
BRANCH="${BRANCH:-claude/ijilhen-buren-dynamic-website-jzy171}"
APP_DIR="${APP_DIR:-/var/www/mmongolia}"
SKIP_SSL="${SKIP_SSL:-0}"

step() { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }
die() { echo "Error: $*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "run as root (sudo bash $0 ...)"
[ -n "$DOMAIN" ] || die "usage: sudo bash $0 <domain> <letsencrypt-email>"
[ "$SKIP_SSL" = "1" ] || [ -n "$LE_EMAIL" ] || die "give an email for Let's Encrypt, or set SKIP_SSL=1"

export DEBIAN_FRONTEND=noninteractive

step "System packages"
apt-get update -y
apt-get install -y software-properties-common ca-certificates curl gnupg unzip git ufw \
  nginx mysql-server certbot python3-certbot-nginx

step "PHP"
# shellcheck disable=SC1091
. /etc/os-release
echo "OS: ${PRETTY_NAME:-unknown} (${VERSION_CODENAME:-?})"

# newest supported PHP that apt can actually install (Laravel 13 needs 8.3+)
pick_php() {
  local v policy
  for v in 8.3 8.4 8.5; do
    # no pipe into grep -q here: with pipefail, SIGPIPE would read as "not found"
    policy="$(apt-cache policy "php${v}-fpm" 2>/dev/null || true)"
    if [[ "$policy" =~ Candidate:\ [0-9] ]]; then
      echo "$v"
      return 0
    fi
  done
  return 1
}

PHP_VER="$(pick_php || true)"

if [ -z "$PHP_VER" ] && [ "${ID:-}" = "ubuntu" ]; then
  # PHP lives in "universe", which some cloud images ship disabled
  add-apt-repository -y universe
  apt-get update -y
  PHP_VER="$(pick_php || true)"
fi

if [ -z "$PHP_VER" ]; then
  if [ "${ID:-}" = "ubuntu" ]; then
    # older releases (e.g. 22.04 ships PHP 8.1): Ondřej Surý's PPA
    add-apt-repository -y ppa:ondrej/php
  elif [ "${ID:-}" = "debian" ]; then
    curl -fsSL https://packages.sury.org/php/apt.gpg -o /usr/share/keyrings/deb.sury.org-php.gpg
    echo "deb [signed-by=/usr/share/keyrings/deb.sury.org-php.gpg] https://packages.sury.org/php/ ${VERSION_CODENAME} main" \
      > /etc/apt/sources.list.d/sury-php.list
  fi
  apt-get update -y
  PHP_VER="$(pick_php || true)"
fi

[ -n "$PHP_VER" ] || die "no PHP 8.3+ package available for ${PRETTY_NAME:-this OS}. Use Ubuntu 22.04/24.04 or Debian 12, or install php8.3-fpm manually and re-run."
echo "Using PHP ${PHP_VER}"

apt-get install -y "php${PHP_VER}-fpm" "php${PHP_VER}-cli" "php${PHP_VER}-mysql" "php${PHP_VER}-mbstring" \
  "php${PHP_VER}-xml" "php${PHP_VER}-curl" "php${PHP_VER}-zip" "php${PHP_VER}-bcmath" "php${PHP_VER}-intl" \
  "php${PHP_VER}-gd"
# opcache is built in from PHP 8.5; separate package before that
apt-get install -y "php${PHP_VER}-opcache" 2>/dev/null || true
update-alternatives --set php "/usr/bin/php${PHP_VER}" 2>/dev/null || true
PHP_FPM="php${PHP_VER}-fpm"

step "Composer"
if ! command -v composer >/dev/null; then
  EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  ACTUAL="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
  [ "$EXPECTED" = "$ACTUAL" ] || die "composer installer checksum mismatch"
  php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
  rm -f /tmp/composer-setup.php
fi

step "Node.js 22"
if ! command -v node >/dev/null || [ "$(node -p 'process.versions.node.split(".")[0]')" -lt 20 ]; then
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
  apt-get install -y nodejs
fi

step "PHP production settings"
cat > "/etc/php/${PHP_VER}/fpm/conf.d/99-mmongolia.ini" <<'INI'
expose_php = Off
memory_limit = 256M
upload_max_filesize = 16M
post_max_size = 16M
opcache.enable = 1
opcache.memory_consumption = 192
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
INI
systemctl enable --now "$PHP_FPM"
systemctl restart "$PHP_FPM"

step "MySQL database"
systemctl enable --now mysql
CRED_FILE=/root/.mmongolia-credentials
if [ -f "$CRED_FILE" ]; then
  # shellcheck disable=SC1090
  . "$CRED_FILE"
else
  DB_PASSWORD="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 28)"
  ADMIN_EMAIL="admin@${DOMAIN}"
  ADMIN_PASSWORD="$(openssl rand -base64 18 | tr -dc 'A-Za-z0-9' | head -c 18)"
  umask 077
  printf 'DB_PASSWORD=%s\nADMIN_EMAIL=%s\nADMIN_PASSWORD=%s\n' "$DB_PASSWORD" "$ADMIN_EMAIL" "$ADMIN_PASSWORD" > "$CRED_FILE"
  umask 022
fi
mysql <<SQL
CREATE DATABASE IF NOT EXISTS mmongolia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'mmongolia'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
ALTER USER 'mmongolia'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON mmongolia.* TO 'mmongolia'@'localhost';
FLUSH PRIVILEGES;
SQL

step "Code"
if [ ! -d "$APP_DIR/.git" ]; then
  mkdir -p "$(dirname "$APP_DIR")"
  git clone --branch "$BRANCH" "$REPO" "$APP_DIR"
fi
git config --global --add safe.directory "$APP_DIR"
cd "$APP_DIR"

FIRST_RUN=0
if [ ! -f .env ]; then
  FIRST_RUN=1
  step "Writing .env"
  sed -e "s|{{DOMAIN}}|${DOMAIN}|g" \
      -e "s|{{DB_PASSWORD}}|${DB_PASSWORD}|g" \
      -e "s|{{ADMIN_EMAIL}}|${ADMIN_EMAIL}|g" \
      -e "s|{{ADMIN_PASSWORD}}|${ADMIN_PASSWORD}|g" \
      deploy/env.production > .env
  [ "$SKIP_SSL" = "1" ] && sed -i "s|^APP_URL=https://|APP_URL=http://|; s|^SESSION_SECURE_COOKIE=true|SESSION_SECURE_COOKIE=false|" .env
fi

step "Building the app (deploy/deploy.sh)"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force
SKIP_PULL=1 PHP_FPM="$PHP_FPM" bash deploy/deploy.sh

if [ "$FIRST_RUN" = "1" ]; then
  step "Seeding content and the first admin"
  php artisan db:seed --force
  php artisan config:cache
fi

step "nginx"
sed -e "s|__DOMAIN__|${DOMAIN}|g" -e "s|__ROOT__|${APP_DIR}|g" -e "s|__PHP_FPM__|${PHP_FPM}|g" deploy/nginx.conf \
  > /etc/nginx/sites-available/mmongolia
ln -sf /etc/nginx/sites-available/mmongolia /etc/nginx/sites-enabled/mmongolia
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

step "Firewall"
ufw allow OpenSSH >/dev/null
ufw allow 'Nginx Full' >/dev/null
ufw --force enable >/dev/null

if [ "$SKIP_SSL" != "1" ]; then
  step "HTTPS (Let's Encrypt)"
  certbot --nginx --non-interactive --agree-tos --redirect -m "$LE_EMAIL" -d "$DOMAIN" -d "www.$DOMAIN"
fi

step "Laravel scheduler"
echo "* * * * * www-data cd ${APP_DIR} && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/mmongolia

step "Daily database backup (03:15, kept 14 days in /var/backups/mmongolia)"
echo "15 3 * * * root bash ${APP_DIR}/deploy/backup.sh daily >> /var/log/mmongolia-backup.log 2>&1" > /etc/cron.d/mmongolia-backup
chmod 644 /etc/cron.d/mmongolia-backup

SCHEME=https; [ "$SKIP_SSL" = "1" ] && SCHEME=http
cat <<DONE

$(printf '\033[1;32m')Done.$(printf '\033[0m')
  Site:   ${SCHEME}://${DOMAIN}
  Admin:  ${SCHEME}://${DOMAIN}/admin
  Login:  ${ADMIN_EMAIL}  /  ${ADMIN_PASSWORD}
  (credentials are also in ${CRED_FILE}, readable by root only)

Sign in and change the password under My profile.
Future updates:  cd ${APP_DIR} && sudo bash deploy/deploy.sh
Backup now:      sudo bash ${APP_DIR}/deploy/backup.sh manual
Restore:         sudo bash ${APP_DIR}/deploy/restore.sh   (lists backups)
DONE
