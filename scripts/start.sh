#!/usr/bin/env bash
# Starts the whole stack: MariaDB (MySQL-compatible), Laravel API and Vite frontend.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DATA="$ROOT/.data/mariadb"
SOCKET="$DATA/mariadb.sock"

if [ ! -d "$DATA/mysql" ]; then
  echo "Initialisation de la base de données..."
  mkdir -p "$DATA"
  mariadb-install-db --datadir="$DATA" --auth-root-authentication-method=normal --user="$(whoami)" --skip-test-db >/dev/null
fi

if ! mysqladmin --socket="$SOCKET" -u root ping >/dev/null 2>&1; then
  echo "Démarrage de MariaDB..."
  mariadbd --datadir="$DATA" --socket="$SOCKET" --port=3307 --bind-address=127.0.0.1 \
    --pid-file="$DATA/mariadb.pid" --log-error="$DATA/mariadb.log" --user="$(whoami)" >/dev/null 2>&1 &
  for _ in $(seq 1 30); do
    mysqladmin --socket="$SOCKET" -u root ping >/dev/null 2>&1 && break
    sleep 1
  done
fi

mysql --socket="$SOCKET" -u root <<'SQL' >/dev/null
CREATE DATABASE IF NOT EXISTS cahier CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'cahier'@'127.0.0.1' IDENTIFIED BY 'cahier_secret';
GRANT ALL PRIVILEGES ON cahier.* TO 'cahier'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

cd "$ROOT/backend"
php artisan migrate --force >/dev/null

if ! curl -sf http://127.0.0.1:8000/api/health >/dev/null 2>&1; then
  echo "Démarrage de l'API Laravel (http://127.0.0.1:8000)..."
  (php artisan serve --host=127.0.0.1 --port=8000 >"$ROOT/.data/api.log" 2>&1 &)
fi

if [ ! -d "$ROOT/frontend/node_modules" ]; then
  (cd "$ROOT/frontend" && npm install >/dev/null)
fi

if ! curl -sf http://127.0.0.1:5173 >/dev/null 2>&1; then
  echo "Démarrage du frontend (http://127.0.0.1:5173)..."
  (cd "$ROOT/frontend" && npm run dev >"$ROOT/.data/frontend.log" 2>&1 &)
fi

echo ""
echo "Application prête :"
echo "  Frontend : http://127.0.0.1:5173"
echo "  API      : http://127.0.0.1:8000/api"
echo "  Login    : admin@ecole.ma / admin12345"
