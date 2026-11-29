#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/home/inversionescapsulacom/navidad_app"
cd "$APP_DIR"

echo "=== 1. Activando modo mantenimiento ==="
php artisan down || true

trap 'php artisan up || true' EXIT

echo "=== 2. Descargando últimos cambios de Git ==="
git pull origin main

echo "=== 3. Instalando dependencias PHP ==="
composer install --no-dev --optimize-autoloader --no-interaction

echo "=== 4. Compilando assets (Vite) ==="
npm ci --no-audit --no-fund
npm run build

echo "=== 5. Ejecutando migraciones ==="
php artisan migrate --force

echo "=== 6. Limpiando y regenerando caché ==="
php artisan optimize:clear
php artisan storage:link || true
php artisan optimize

echo "=== 7. Desactivando modo mantenimiento ==="
php artisan up
trap - EXIT

echo "=== Deploy completado en https://navidad.inversionescapsula.com ==="
