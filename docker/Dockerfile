FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip \
        libzip-dev libonig-dev libicu-dev \
        libpng-dev libjpeg62-turbo-dev \
        libfreetype6-dev libwebp-dev \
    && docker-php-ext-configure gd \
        --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql mbstring zip intl bcmath gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

COPY docker/php.ini /usr/local/etc/php/conf.d/99-local.ini

ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html
