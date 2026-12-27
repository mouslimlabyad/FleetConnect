#!/usr/bin/env bash
# FleetConnect - automated tests. They run on a temporary copy of the site and on their own database
# (fleetconnect_test, dropped and recreated each time): your fleetconnect database is never touched.
# Usage (Git Bash): bash tests/run.sh                      all the scenarios
#                   bash tests/run.sh sprint21 cautions    only these ones
# Optional: TEST_DB (fleetconnect_test), DB_PORT (3309), DB_USER (root), DB_PASS (empty), MYSQL_BIN, PHP_BIN, TEST_PORT (8099)
set -euo pipefail
cd "$(dirname "$0")/.."

PORT="${DB_PORT:-3309}"; USER_DB="${DB_USER:-root}"; PASS_DB="${DB_PASS:-}"; WEB="${TEST_PORT:-8099}"
BIN="${MYSQL_BIN:-$(command -v mysql || ls /c/wamp64/bin/mysql/*/bin/mysql.exe /c/wamp64/bin/mariadb/*/bin/mysql.exe 2>/dev/null | tail -1 || true)}"
PHP="${PHP_BIN:-$(command -v php || ls /c/wamp64/bin/php/php*/php.exe 2>/dev/null | sort -V | tail -1 || true)}"
if [ -z "${MYSQL_BIN:-}" ] && [ -d /mnt/c/wamp64 ]; then
  echo "ERROR: this is WSL (the \"bash\" of PowerShell). Run the tests from Git Bash."; exit 1
fi
[ -n "$BIN" ] || { echo "ERROR: MySQL client not found. Run: MYSQL_BIN=/path/to/mysql.exe bash tests/run.sh"; exit 1; }
[ -n "$PHP" ] || { echo "ERROR: php not found. Run: PHP_BIN=/path/to/php.exe bash tests/run.sh"; exit 1; }
DB="${TEST_DB:-fleetconnect_test}"
ARGS=(--default-character-set=utf8mb4 -h 127.0.0.1 -P "$PORT" -u "$USER_DB")
[ -n "$PASS_DB" ] && ARGS+=("-p$PASS_DB")
sql() { "$BIN" "${ARGS[@]}" "$@"; }

echo "1. PHP syntax"
git ls-files -co --exclude-standard -- '*.php' | while read -r f; do
  if [ -f "$f" ]; then "$PHP" -l "$f" >/dev/null || { echo "Syntax error: $f"; exit 1; }; fi
done

echo "2. Test copy and database"
TMP=$(mktemp -d)
SERVEUR=""
trap '[ -n "$SERVEUR" ] && kill "$SERVEUR" 2>/dev/null; rm -rf "$TMP"' EXIT
git ls-files -co --exclude-standard | grep -v '^mobile/' | while read -r f; do
  if [ -f "$f" ]; then mkdir -p "$TMP/$(dirname "$f")"; cp "$f" "$TMP/$f"; fi
done
sed "s/your_user/$USER_DB/; s/your_password/$PASS_DB/; s/'3309'/'$PORT'/; s/'localhost'/'127.0.0.1'/; s/= 'fleetconnect'/= '$DB'/" config/db.example.php > "$TMP/config/db.php"
cat > "$TMP/config/config.local.php" <<CFG
<?php
return ['base_url' => '', 'env' => 'dev', 'site_url' => 'http://127.0.0.1:$WEB', 'mail' => ['transport' => 'fichier']];
CFG
sql -e "DROP DATABASE IF EXISTS $DB"
sed "s/IF NOT EXISTS fleetconnect/IF NOT EXISTS $DB/; s/^USE fleetconnect;/USE $DB;/" database/schema.sql | sql
sql "$DB" -e "CREATE TABLE schema_migrations (version VARCHAR(100) PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP)"
for f in $(ls database/migrations/*.sql | sort); do
  v=$(basename "$f" .sql)
  # An agency account created before Sprint 19 must become a manager
  if [[ "$v" == 008_* ]]; then
    sql "$DB" -e "INSERT INTO agences (nom, slug, ville, id_plan, statut_abonnement) VALUES ('Ancienne', 'ancienne', 'Rabat', 1, 'actif');
                  INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES (LAST_INSERT_ID(), 'Ancien compte', 'ancien@test.ma', 'x', 'agence_admin')"
  fi
  # Before Sprint 21: a returned booking, a car archived with a journal, and one archived without
  if [[ "$v" == 010_* ]]; then
    sql "$DB" -e "SET @ag = (SELECT id FROM agences WHERE slug = 'ancienne'), @cl = (SELECT id FROM utilisateurs WHERE email = 'ancien@test.ma');
                  INSERT INTO vehicules (id_agence, marque, modele, immatriculation, prix_jour, statut, created_at) VALUES
                    (@ag, 'Test', 'Migration', 'MIG-1', 300, 'archive', '2025-02-01 09:00:00'), (@ag, 'Test', 'Migration', 'MIG-2', 300, 'archive', '2025-03-01 09:00:00');
                  SET @v = (SELECT id FROM vehicules WHERE immatriculation = 'MIG-1');
                  INSERT INTO journal (id_agence, action, objet_type, objet_id, created_at) VALUES (@ag, 'flotte.retirer', 'vehicule', @v, '2025-09-30 12:00:00');
                  INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, date_debut, date_fin, nb_jours, prix_total, statut_reservation) VALUES
                    (@v, @ag, @cl, '2025-04-01', '2025-04-05', 5, 1500, 'terminee'), (@v, @ag, @cl, '2025-05-01', '2025-05-05', 5, 1500, 'terminee');
                  INSERT INTO etats_des_lieux (id_reservation, type, kilometrage, carburant, created_at)
                    SELECT id, 'retour', 100, 8, '2025-04-03 17:00:00' FROM reservations WHERE date_debut = '2025-04-01'"
  fi
  sql "$DB" < "$f"
  sql "$DB" -e "INSERT INTO schema_migrations (version) VALUES ('$v')"
done

echo "3. Scenarios"
# No code cache: tests/emails.php changes the settings while the server runs
"$PHP" -d opcache.enable=0 -S "127.0.0.1:$WEB" -t "$TMP" >"$TMP/serveur.log" 2>&1 &
SERVEUR=$!
sleep 1
CODE=0
for t in ${@:-sprint19 regles sprint20 disponibilite sprint21 cautions statistiques emails}; do
  echo; echo "== $t"
  "$PHP" "tests/$t.php" "http://127.0.0.1:$WEB" "$TMP" || CODE=1
done
if [ $# -eq 0 ]; then
  echo; echo "== service worker"
  if command -v node >/dev/null; then node --test tests/sw.test.mjs || CODE=1; else echo "not run: Node.js is not installed"; fi
fi
if grep -E "PHP (Warning|Notice|Deprecated|Fatal|Parse)" "$TMP/serveur.log"; then
  echo "FAIL: PHP messages in the server log (above)"; CODE=1
fi
exit "$CODE"
