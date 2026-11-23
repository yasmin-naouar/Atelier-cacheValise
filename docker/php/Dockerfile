FROM php:8.4-apache

ARG UID=1000
ARG GID=1000

ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql bcmath gd intl zip opcache

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Apache runs as the host user so files created in the mounted project stay editable.
RUN groupmod -o -g ${GID} www-data && usermod -o -u ${UID} -g ${GID} www-data \
    && a2enmod rewrite \
    && echo "ServerName localhost" > /etc/apache2/conf-enabled/servername.conf
COPY vhost.conf /etc/apache2/sites-available/000-default.conf
COPY php.ini /usr/local/etc/php/conf.d/zz-app.ini

ENV COMPOSER_HOME=/tmp/composer
WORKDIR /var/www/html
