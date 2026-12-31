FROM composer:2 AS dependencias
WORKDIR /app
COPY composer.json composer.lock ./
# faker (de desarrollo) hace falta para los datos ficticios.
RUN composer install --no-interaction --no-scripts --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-scripts

# Ubuntu 24.04 trae PHP 8.3, la misma versión que se usa en el equipo de desarrollo.
FROM ubuntu:24.04
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y --no-install-recommends \
        apache2 libapache2-mod-php8.3 php8.3-pgsql php8.3-mbstring php8.3-xml php8.3-curl php8.3-intl ca-certificates tzdata \
    && a2enmod rewrite headers && rm -rf /var/lib/apt/lists/*
COPY docker/php.ini /etc/php/8.3/apache2/conf.d/99-publicacion.ini
COPY docker/apache.conf /etc/apache2/conf-enabled/publicacion.conf
RUN sed -i 's#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf && rm -f /var/www/html/index.html
COPY --from=dependencias /app /var/www/html
WORKDIR /var/www/html
RUN mkdir -p storage/app/private storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && php artisan package:discover
CMD ["/var/www/html/docker/inicio.sh"]
