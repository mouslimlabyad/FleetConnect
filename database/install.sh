#!/usr/bin/env bash
# FleetConnect - local setup for Git Bash + WampServer
# Usage:  bash database/install.sh            (first install, with demo data)
#         bash database/install.sh --reset    (drop and recreate the fleetconnect database, with demo data)
#         bash database/install.sh --prod     (no demo data: plans only)
# Optional variables: DB_PORT (default 3309), DB_USER (root), DB_PASS (empty), MYSQL_BIN
set -euo pipefail
cd "$(dirname "$0")/.."

PORT="${DB_PORT:-3309}"
USER_DB="${DB_USER:-root}"
PASS_DB="${DB_PASS:-}"
BIN="${MYSQL_BIN:-}"

if [ -z "$BIN" ]; then
  # /c = Git Bash, /mnt/c = WSL (the "bash" that PowerShell starts)
  BIN=$(ls {/c,/mnt/c}/wamp64/bin/mysql/*/bin/mysql.exe {/c,/mnt/c}/wamp64/bin/mariadb/*/bin/mysql.exe 2>/dev/null | tail -1 || true)
fi
[ -n "$BIN" ] || { echo "ERROR: MySQL client not found. Run: MYSQL_BIN=/path/to/mysql.exe bash database/install.sh"; exit 1; }

ARGS=(--default-character-set=utf8mb4 -h 127.0.0.1 -P "$PORT" -u "$USER_DB")
[ -n "$PASS_DB" ] && ARGS+=("-p$PASS_DB")

echo "Client : $BIN"
echo "Server : 127.0.0.1:$PORT (user $USER_DB)"
"$BIN" "${ARGS[@]}" -e "SELECT 1" >/dev/null || { echo "ERROR: cannot connect. Is WampServer green? Right port/user/password?"; exit 1; }

if "$BIN" "${ARGS[@]}" -N -e "SHOW DATABASES LIKE 'fleetconnect'" | grep -qx fleetconnect; then
  if [[ " $* " == *" --reset "* ]]; then
    "$BIN" "${ARGS[@]}" -e "DROP DATABASE fleetconnect"
    echo "Database 'fleetconnect' dropped."
  else
    echo "Database 'fleetconnect' already exists. Nothing changed. Use --reset to recreate it (ALL ITS DATA WILL BE LOST)."
    exit 1
  fi
fi

"$BIN" "${ARGS[@]}" < database/schema.sql
echo "Schema and demo data imported."
MYSQL_BIN="$BIN" DB_PORT="$PORT" DB_USER="$USER_DB" DB_PASS="$PASS_DB" bash database/migrate.sh
if [[ " $* " != *" --prod "* ]]; then
  "$BIN" "${ARGS[@]}" < database/seeds/demo_base.sql
  "$BIN" "${ARGS[@]}" < database/seeds/demo_catalogue.sql
  echo "Demo data loaded (2 agencies, 13 cars). Use --prod to skip it."
fi

if [ ! -f config/db.php ]; then
  cp config/db.example.php config/db.php
  sed -i "s/your_user/$USER_DB/; s/your_password/$PASS_DB/; s/'3309'/'$PORT'/" config/db.php
  echo "config/db.php created."
fi
echo "DONE. Open http://localhost/fleetconnect/"
