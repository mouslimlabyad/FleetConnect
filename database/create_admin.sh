#!/usr/bin/env bash
# Creates a super_admin or an agency admin account (Git Bash + WampServer).
# Usage: bash database/create_admin.sh          (optional: PHP_BIN=/path/to/php.exe)
#        bash database/create_admin.sh --sql    prints the SQL to paste in phpMyAdmin (host without SSH)
set -euo pipefail
cd "$(dirname "$0")/.."

# /c = Git Bash, /mnt/c = WSL (the "bash" that PowerShell starts)
PHP_BIN="${PHP_BIN:-$(ls {/c,/mnt/c}/wamp64/bin/php/php*/php.exe 2>/dev/null | sort -V | tail -1 || true)}"
[ -n "$PHP_BIN" ] || { echo "ERROR: php.exe not found. Run: PHP_BIN=/path/to/php.exe bash database/create_admin.sh"; exit 1; }

read -rp "Nom complet : " NOM
read -rp "Email : " EMAIL
read -rp "Rôle (1 = super_admin, 2 = gérant d'agence) [1] : " R
AGENCE=""
ROLE="super_admin"
if [ "${R:-1}" = "2" ]; then
  ROLE="agence_admin"
  read -rp "ID de l'agence [1] : " AGENCE
  AGENCE="${AGENCE:-1}"
fi
read -rsp "Mot de passe (8 caractères min.) : " PW; echo

# WSLENV: lets WSL hand the variable to php.exe
WSLENV="${WSLENV:+$WSLENV:}FC_ADMIN_PASSWORD" FC_ADMIN_PASSWORD="$PW" "$PHP_BIN" database/create_super_admin.php --nom="$NOM" --email="$EMAIL" --role="$ROLE" --agence="$AGENCE" ${1:+"$1"}
