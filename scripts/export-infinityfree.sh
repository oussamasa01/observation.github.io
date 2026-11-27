#!/usr/bin/env bash
# Prépare un dossier prêt à uploader sur InfinityFree.
# Résultat : dist-infinityfree/htdocs + dist-infinityfree/cahier.sql
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="$ROOT/dist-infinityfree"
STAGE="$OUT/stage"
HTDOCS="$OUT/htdocs"
SOCKET="$ROOT/.data/mariadb/mariadb.sock"

echo "Nettoyage de l'export précédent..."
rm -rf "$OUT"
mkdir -p "$STAGE" "$HTDOCS"

echo "Préparation du backend (vendor production, sans autoload optimisé)..."
cp -a "$ROOT/backend/." "$STAGE/"
rm -rf "$STAGE/tests" "$STAGE/.git" "$STAGE/.claude" \
       "$STAGE/AGENTS.md" "$STAGE/CLAUDE.md" "$STAGE/.mcp.json" \
       "$STAGE/phpunit.xml" "$STAGE/.phpunit.result.cache" \
       "$STAGE/package.json" "$STAGE/vite.config.js" "$STAGE/README.md"
cd "$STAGE"
composer install --no-dev --no-interaction --quiet
composer config optimize-autoloader false --quiet
composer dump-autoload --no-dev --quiet
php artisan optimize:clear --quiet
find bootstrap/cache -maxdepth 1 -type f ! -name '.gitignore' -delete 2>/dev/null || true
find storage/framework/views -type f -delete 2>/dev/null || true
find storage/framework/cache/data -type f -delete 2>/dev/null || true
find storage/framework/sessions -type f -delete 2>/dev/null || true

echo "Build du frontend..."
cd "$ROOT/frontend"
npm ci --silent
npm run build --silent

echo "Assemblage de htdocs..."
cp -a "$STAGE/." "$HTDOCS/"
cp -a "$ROOT/frontend/dist/." "$HTDOCS/public/"
rm -f "$HTDOCS/public/storage"
cp "$ROOT/deploy/infinityfree/root.htaccess" "$HTDOCS/.htaccess"
cp "$ROOT/deploy/infinityfree/public.htaccess" "$HTDOCS/public/.htaccess"

APP_KEY="$(grep -E '^APP_KEY=' "$ROOT/backend/.env" 2>/dev/null | head -n 1 | cut -d= -f2- | tr -d '\r' || true)"
sed "s|__APP_KEY__|${APP_KEY}|g" "$ROOT/deploy/infinityfree/.env.example" > "$HTDOCS/.env"

rm -rf "$STAGE"

echo "Export SQL..."
if mysqladmin --socket="$SOCKET" -u root ping >/dev/null 2>&1; then
  mysqldump --socket="$SOCKET" -u root \
    --no-tablespaces --single-transaction --skip-comments \
    cahier > "$OUT/cahier.sql"
else
  echo "MariaDB locale arrêtée : lancez ./scripts/start.sh puis relancez cet export." >&2
  exit 1
fi

echo ""
echo "Export prêt :"
echo "  $HTDOCS"
echo "  $OUT/cahier.sql"
echo ""
echo "Étapes suivantes :"
echo "  1. Éditer $HTDOCS/.env avec les identifiants MySQL InfinityFree et le domaine."
echo "  2. Importer cahier.sql via phpMyAdmin."
echo "  3. Uploader tout le contenu de htdocs/ dans le dossier htdocs du compte InfinityFree."
