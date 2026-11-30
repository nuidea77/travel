#!/usr/bin/env bash
#
# Back up the database to a compressed, timestamped file.
#
#   sudo bash deploy/backup.sh            # manual backup
#   sudo bash deploy/backup.sh pre-deploy # labelled backup (deploy.sh does this)
#
# Runs daily from cron (installed by server-setup.sh). Keeps KEEP_DAYS days
# (default 14; 0 = keep all) of backups in BACKUP_DIR (default /var/backups/mmongolia, root-only).
# Each dump is consistent (single transaction), verified after writing,
# and the run fails loudly if anything is wrong.
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/mmongolia}"
KEEP_DAYS="${KEEP_DAYS:-14}"
LABEL="${1:-daily}"

cd "$APP_DIR"
[ -f .env ] || { echo "Missing $APP_DIR/.env" >&2; exit 1; }

# read a value from .env, stripping surrounding quotes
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
STAMP="$(date +%Y-%m-%d_%H%M%S)"

umask 077
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

case "$DB_CONNECTION" in
  mysql|mariadb)
    DB_NAME="$(env_get DB_DATABASE)"
    OUT="$BACKUP_DIR/${DB_NAME}_${STAMP}_${LABEL}.sql.gz"

    # credentials go through a private temp file, never the command line
    CNF="$(mktemp)"
    trap 'rm -f "$CNF" "$OUT.tmp"' EXIT
    write_cnf "$CNF"

    mysqldump --defaults-extra-file="$CNF" \
      --single-transaction --quick --routines --triggers --no-tablespaces \
      --default-character-set=utf8mb4 "$DB_NAME" | gzip -9 > "$OUT.tmp"

    gzip -t "$OUT.tmp"
    zcat "$OUT.tmp" | tail -n1 | grep -q "Dump completed" \
      || { echo "Backup looks incomplete: $OUT.tmp" >&2; exit 1; }
    mv "$OUT.tmp" "$OUT"
    ;;
  sqlite)
    SRC="$(env_get DB_DATABASE)"
    SRC="${SRC:-database/database.sqlite}"
    OUT="$BACKUP_DIR/sqlite_${STAMP}_${LABEL}.sqlite.gz"
    SNAP="$(mktemp)"
    trap 'rm -f "$SNAP" "$OUT.tmp"' EXIT
    if command -v sqlite3 >/dev/null; then
      sqlite3 "$SRC" ".backup '$SNAP'"   # consistent even while the site writes
    else
      cp "$SRC" "$SNAP"
    fi
    gzip -9 -c "$SNAP" > "$OUT.tmp"
    gzip -t "$OUT.tmp"
    mv "$OUT.tmp" "$OUT"
    ;;
  *)
    echo "Unsupported DB_CONNECTION: $DB_CONNECTION" >&2
    exit 1
    ;;
esac

# rotate: drop backups older than KEEP_DAYS (KEEP_DAYS=0 keeps everything)
if [ "$KEEP_DAYS" -gt 0 ]; then
  find "$BACKUP_DIR" -maxdepth 1 -type f -name '*.gz' -mtime +"$KEEP_DAYS" -delete
fi

echo "Backup written: $OUT ($(du -h "$OUT" | cut -f1))"
