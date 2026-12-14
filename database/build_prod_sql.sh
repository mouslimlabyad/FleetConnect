#!/usr/bin/env bash
# FleetConnect - build ONE SQL file for a host without SSH (import it in phpMyAdmin).
# Contains: schema (tables + plans), every migration, and their records in schema_migrations. No demo data.
# Usage: bash database/build_prod_sql.sh   ->   dist/fleetconnect_prod.sql
# Note: the file starts with CREATE DATABASE fleetconnect. On a host where the database name is imposed
# (e.g. user_fleet), create it in the control panel, then remove the first 3 lines of the file.
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p dist
OUT=dist/fleetconnect_prod.sql
{
  echo "-- FleetConnect production install, generated on $(date '+%Y-%m-%d %H:%M')"
  cat database/schema.sql
  echo
  echo "CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;"
  for f in $(ls database/migrations/*.sql | sort); do
    echo; echo "-- ===== $(basename "$f") ====="
    cat "$f"
    echo; echo "INSERT INTO schema_migrations (version) VALUES ('$(basename "$f" .sql)');"
  done
} > "$OUT"
echo "Written: $OUT ($(wc -l < "$OUT") lines). Import it in phpMyAdmin, then create the first admin (see docs/08-deploiement.md)."
