#!/usr/bin/env bash
# FleetConnect - apply database migrations in order (Git Bash + WampServer).
# Usage: bash database/migrate.sh        Optional: DB_PORT, DB_USER, DB_PASS, MYSQL_BIN
# Each file of database/migrations/NNN_*.sql is applied once and recorded in the table schema_migrations.
set -euo pipefail
cd "$(dirname "$0")/.."

PORT="${DB_PORT:-3309}"; USER_DB="${DB_USER:-root}"; PASS_DB="${DB_PASS:-}"; BIN="${MYSQL_BIN:-}"
if [ -z "$BIN" ]; then
  # /c = Git Bash, /mnt/c = WSL (the "bash" that PowerShell starts)
  BIN=$(ls {/c,/mnt/c}/wamp64/bin/mysql/*/bin/mysql.exe {/c,/mnt/c}/wamp64/bin/mariadb/*/bin/mysql.exe 2>/dev/null | tail -1 || true)
fi
[ -n "$BIN" ] || { echo "ERROR: MySQL client not found. Run: MYSQL_BIN=/path/to/mysql.exe bash database/migrate.sh"; exit 1; }
ARGS=(--default-character-set=utf8mb4 -h 127.0.0.1 -P "$PORT" -u "$USER_DB" fleetconnect)
[ -n "$PASS_DB" ] && ARGS+=("-p$PASS_DB")

"$BIN" "${ARGS[@]}" -e "CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB"

applied=0
for f in $(ls database/migrations/*.sql 2>/dev/null | sort); do
  v=$(basename "$f" .sql)
  if [ -n "$("$BIN" "${ARGS[@]}" -N -e "SELECT 1 FROM schema_migrations WHERE version='$v'")" ]; then
    continue
  fi
  echo "Applying $v ..."
  "$BIN" "${ARGS[@]}" < "$f"
  "$BIN" "${ARGS[@]}" -e "INSERT INTO schema_migrations (version) VALUES ('$v')"
  applied=$((applied+1))
done
echo "Migrations applied: $applied. Database is up to date."
