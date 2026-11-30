#!/usr/bin/env bash
#
# Restore the database from a backup made by deploy/backup.sh.
#
#   sudo bash deploy/restore.sh                      # list available backups
#   sudo bash deploy/restore.sh /var/backups/mmongolia/<file>.sql.gz
#
# Before touching anything it takes a fresh "pre-restore" backup of the
# current database, so a restore can itself be undone. Asks you to type
# RESTORE to confirm. The site is in maintenance mode while it runs.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/mmongolia}"
FILE="${1:-}"

cd "$APP_DIR"

if [ -z "$FILE" ]; then
  echo "Backups in $BACKUP_DIR (newest first):"
  # shellcheck disable=SC2012
  ls -1t "$BACKUP_DIR"/*.gz 2>/dev/null | head -n 30 || echo "  (none)"
  echo
  echo "Usage: sudo bash deploy/restore.sh <backup-file>"
  exit 0
fi

[ -f "$FILE" ] || { echo "No such file: $FILE" >&2; exit 1; }
gzip -t "$FILE" || { echo "Backup file is corrupt: $FILE" >&2; exit 1; }

env_get() {
  local v
  v="$(grep -E "^$1=" .env | tail -n1 | cut -d= -f2-)"
  if [[ "$v" == \"*\" ]]; then
    v="${v:1:${#v}-2}"; v="${v//\\\"/\"}"
  elif [[ "$v" == \'*\' ]]; then
    v="${v:1:${#v}-2}"
  fi
  printf '%s' "$v"
}

# MySQL client option file: values quoted, so '#', spaces and quotes in a
# password survive (unquoted, '#' would start a comment)
cnf_quote() { local v="${1//\\/\\\\}"; printf '"%s"' "${v//\"/\\\"}"; }
write_cnf() {
  {
    echo "[client]"
    echo "user=$(cnf_quote "$(env_get DB_USERNAME)")"
    echo "password=$(cnf_quote "$(env_get DB_PASSWORD)")"
    echo "host=$(cnf_quote "$(env_get DB_HOST)")"
    echo "port=$(env_get DB_PORT)"
  } > "$1"
}
DB_CONNECTION="$(env_get DB_CONNECTION)"
DB_NAME="$(env_get DB_DATABASE)"
[ "$DB_CONNECTION" = "sqlite" ] && DB_NAME="${DB_NAME:-database/database.sqlite}"

echo "This replaces ALL data in database '$DB_NAME' with:"
echo "  $FILE"
read -r -p "Type RESTORE to continue: " answer
[ "$answer" = "RESTORE" ] || { echo "Cancelled."; exit 1; }

echo "Saving the current database first..."
# KEEP_DAYS=0: no rotation now, so the file being restored is never deleted
KEEP_DAYS=0 bash "$APP_DIR/deploy/backup.sh" pre-restore

php artisan down --retry=30 || true
trap 'php artisan up >/dev/null 2>&1 || true' EXIT

case "$DB_CONNECTION" in
  mysql|mariadb)
    CNF="$(mktemp)"
    trap 'rm -f "$CNF"; php artisan up >/dev/null 2>&1 || true' EXIT
    chmod 600 "$CNF"
    write_cnf "$CNF"
    # empty the database first, so tables added after the backup don't linger
    # and break the next migrate (the pre-restore backup above has them)
    DROPS="$(mysql --defaults-extra-file="$CNF" -N -B -e \
      "SELECT CONCAT('DROP TABLE IF EXISTS \`', table_name, '\`;') FROM information_schema.tables WHERE table_schema = DATABASE()" "$DB_NAME")"
    if [ -n "$DROPS" ]; then
      printf 'SET FOREIGN_KEY_CHECKS=0;\n%s\nSET FOREIGN_KEY_CHECKS=1;\n' "$DROPS" \
        | mysql --defaults-extra-file="$CNF" "$DB_NAME"
    fi
    zcat "$FILE" | mysql --defaults-extra-file="$CNF" --default-character-set=utf8mb4 "$DB_NAME"
    ;;
  sqlite)
    zcat "$FILE" > "$DB_NAME.restoring"
    mv "$DB_NAME.restoring" "$DB_NAME"
    ;;
  *)
    echo "Unsupported DB_CONNECTION: $DB_CONNECTION" >&2
    exit 1
    ;;
esac

php artisan cache:clear >/dev/null 2>&1 || true
php artisan up
trap - EXIT
echo "Restored from $FILE"
