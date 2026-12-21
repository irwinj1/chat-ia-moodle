#!/bin/bash
set -e

# Los bind mounts conservan los permisos del host y pueden ocultar el chown hecho
# durante el build. PHP-FPM necesita escribir en storage y bootstrap/cache.
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# vendor/ vive en un volumen que sobrevive a los rebuilds: se sincroniza con composer.lock
# para que una dependencia nueva no deje el backend sin arrancar (si ya está al día, es inmediato)
echo "==> Sincronizando dependencias de Composer..."
composer install --no-interaction --prefer-dist --no-progress

if [ ! -f .env ]; then
  echo "==> No existe .env, creándolo desde .env.example..."
  cp .env.example .env
fi

if ! grep -qE '^APP_KEY=.+' .env; then
  echo "==> Generando APP_KEY..."
  php artisan key:generate --no-interaction --force
fi

if ! grep -qE '^JWT_SECRET=.+' .env; then
  echo "==> Generando JWT_SECRET..."
  php artisan jwt:secret --no-interaction --force
fi

echo "==> Esperando a PostgreSQL..."
until php -r "new PDO('pgsql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE}', '${DB_USERNAME}', '${DB_PASSWORD}');" 2>/dev/null; do
  echo "    PostgreSQL no disponible aún, reintentando en 2s..."
  sleep 2
done
echo "    PostgreSQL listo."

echo "==> Ejecutando migraciones..."
php artisan migrate --no-interaction --force

echo "==> Ejecutando seeders..."
php artisan db:seed --no-interaction --force

echo "==> Iniciando PHP-FPM y Nginx en 0.0.0.0:8000 (modo concurrente SSE)..."
php-fpm -D
exec nginx -g "daemon off;"
