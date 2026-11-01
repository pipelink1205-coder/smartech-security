#!/usr/bin/env bash
# Deploy de producción · Hostinger VPS (/var/www/smartech)
# Uso:  cd /var/www/smartech && bash deploy.sh
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/smartech}"
WEB_USER="${WEB_USER:-www-data}"   # usuario del servidor web (nginx/apache)

cd "$APP_DIR"
echo "=== Smart Tech Security · deploy ($APP_DIR) ==="

LOCK_BEFORE="$(sha1sum composer.lock 2>/dev/null || true)"

echo "[1/6] git pull"
git pull --ff-only

echo "[2/6] composer (solo si cambió composer.lock)"
if [ "$LOCK_BEFORE" != "$(sha1sum composer.lock 2>/dev/null || true)" ] || [ ! -d vendor ]; then
    composer install --no-dev --optimize-autoloader --no-interaction
else
    echo "      sin cambios en dependencias"
fi

echo "[3/6] migraciones"
php artisan migrate --force --no-interaction

echo "[4/6] servicios (updateOrCreate por slug, no duplica)"
php artisan db:seed --class=ServiceSeeder --force --no-interaction

echo "[5/6] limpiar caché"
php artisan optimize:clear

echo "[6/6] reiniciar worker de colas (si existe) y permisos"
php artisan queue:restart || true
if [ "$(id -u)" -eq 0 ]; then
    chown -R "$WEB_USER":"$WEB_USER" storage bootstrap/cache
fi

echo
echo "Listo. Probar:"
echo "  https://smarttechsecurity.com.co/"
echo "  https://smarttechsecurity.com.co/unidades-residenciales"
echo "  https://smarttechsecurity.com.co/sitemap.xml"
