FROM php:8.4-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends mariadb-server \
 && docker-php-ext-install pdo_mysql

# Render sets PORT, and 10000 is its default. A small worker limit suits the free 512 MB plan.
ENV PORT=10000 DEMO=1
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/\*:80>/*:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
 && sed -i -E 's/MaxRequestWorkers\s+[0-9]+/MaxRequestWorkers 20/' /etc/apache2/mods-available/mpm_prefork.conf

COPY start.sh schema.sql /srv/
COPY .htaccess *.php *.css *.js /var/www/html/
COPY includes /var/www/html/includes
COPY images /var/www/html/images

CMD ["bash", "/srv/start.sh"]
