# Versión fijada para no quedar en un parche vulnerable por la caché de Docker: 8.4.28 (2026-11-19)
# es el último parche de seguridad del branch 8.4 e incluye las correcciones de 8.4.27
# (CVE-2026-109618 y CVE-2026-109619, RCE sin autenticación). Subirla con cada release de seguridad.
# Usa PHP-FPM + Nginx para soportar SSE concurrente y múltiples usuarios sin bloqueo monoproceso.
FROM php:8.4.28-fpm

# Dependencias del sistema
RUN --network=host apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    nginx \
    libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Configuración Nginx y PHP-FPM optimizada para SSE y ejecuciones largas de agentes
COPY docker/backend/nginx.conf /etc/nginx/sites-available/default
COPY docker/backend/php-fpm.conf /usr/local/etc/php-fpm.d/zz-chat-innovacion.conf

WORKDIR /var/www/backend

# Copiar archivos de dependencias primero (cache de capas)
COPY apps/backend/composer.json apps/backend/composer.lock ./

# Instalar dependencias sin scripts (los archivos completos aún no están)
RUN --network=host composer install --no-scripts --no-autoloader --prefer-dist

# Copiar el resto del código
COPY apps/backend/ .

# Completar autoloader
RUN --network=host composer dump-autoload --optimize

# Permisos de Laravel
RUN chown -R www-data:www-data /var/www/backend/storage /var/www/backend/bootstrap/cache \
    && chmod -R 775 /var/www/backend/storage /var/www/backend/bootstrap/cache

EXPOSE 8000

# Se invoca con bash para no depender del permiso de ejecución del archivo: un repositorio creado en
# Windows lo versiona sin él, y en desarrollo el volumen de apps/backend reemplaza el de la imagen
ENTRYPOINT ["bash", "/var/www/backend/docker/entrypoint.sh"]

