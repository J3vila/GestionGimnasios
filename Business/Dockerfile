FROM php:8.5-apache
WORKDIR /var/www/html 

RUN a2enmod rewrite
RUN a2enmod actions

# Composer oficial (evita el hash fijo del instalador, que se rompe cuando cambia)
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY ./Business/composer.json .
COPY ./Business/composer.lock .
COPY ./Business/.env .
COPY ./Business/phpunit.xml .

RUN apt update && apt install -y zip
RUN apt update && apt install -y git

RUN composer install

COPY ./Business/public ./public
COPY ./Business/src ./src
COPY ./Business/tests ./tests
COPY ./docs/openapi.yaml ./docs/openapi.yaml

RUN composer dump-autoload

RUN sed -i 's/DocumentRoot.*$/DocumentRoot \/var\/www\/html\/public/' /etc/apache2/sites-enabled/000-default.conf