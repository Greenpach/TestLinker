#!/usr/bin/env bash
# Met à jour TestLinker sur le serveur, depuis la branche main.
# Usage (en tant que l'utilisateur qui possède /var/www/testlinker) :
#   cd /var/www/testlinker && bash deploy/scripts/deploy.sh
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/testlinker}"
BRANCH="${BRANCH:-main}"
BUILD_FRONTEND="${BUILD_FRONTEND:-0}"   # 1 si la PWA est servie par ce serveur (sinon Cloudflare Pages)

cd "$APP_DIR"
echo "==> Récupération du code ($BRANCH)"
git fetch --prune origin "$BRANCH"
git checkout -q "$BRANCH"
git reset -q --hard "origin/$BRANCH"

cd backend
echo "==> Mode maintenance"
php artisan down --retry=15 || true
trap 'php artisan up' EXIT

echo "==> Dépendances PHP (sans les outils de développement)"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "==> Base de données"
php artisan migrate --force

echo "==> Caches de configuration, de routes et de vues"
php artisan optimize:clear
php artisan optimize
php artisan storage:link 2>/dev/null || true

echo "==> Redémarrage du worker (il relit le nouveau code)"
php artisan queue:restart

if [ "$BUILD_FRONTEND" = "1" ]; then
  echo "==> Construction de la PWA"
  cd "$APP_DIR/frontend"
  npm ci
  npm run build
fi

echo "==> Terminé : $(git -C "$APP_DIR" log -1 --format='%h %s')"
