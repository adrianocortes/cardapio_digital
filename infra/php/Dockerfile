FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql mysqli \
    && a2enmod rewrite

COPY infra/php/vhost.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/pontoarabe

EXPOSE 80
