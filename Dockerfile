FROM wordpress:6-php8.2-apache
COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini
