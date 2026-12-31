#!/bin/sh
set -e
cd /var/www/html
if [ -z "$CLAVE_PRUEBA" ] || [ "${#CLAVE_PRUEBA}" -lt 8 ]; then echo "Falta CLAVE_PRUEBA (mínimo 8 caracteres)"; exit 1; fi
# Render genera la clave en base64, sin el prefijo que espera Laravel.
case "$APP_KEY" in base64:*) ;; *) export APP_KEY="base64:$APP_KEY" ;; esac
export APP_URL="${RENDER_EXTERNAL_URL:-http://localhost}"
PORT="${PORT:-10000}"
sed -ri "s/^Listen .*/Listen $PORT/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:$PORT>/" /etc/apache2/sites-available/000-default.conf
php artisan config:cache
php artisan route:cache
php artisan view:cache
# La base puede tardar en estar lista la primera vez.
n=0
until php artisan migrate --force; do
    n=$((n + 1))
    [ "$n" -ge 20 ] && exit 1
    sleep 3
done
php artisan publicacion:preparar
chown -R www-data:www-data storage bootstrap/cache
exec apache2ctl -D FOREGROUND
