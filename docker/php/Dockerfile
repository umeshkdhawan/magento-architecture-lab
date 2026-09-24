FROM php:8.3-fpm-bookworm

ARG COMPOSER_VERSION=2

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    curl \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libicu-dev \
    libxml2-dev \
    libxslt1-dev \
    libzip-dev \
    libonig-dev \
    libssl-dev \
    libsodium-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        ftp \
        intl \
        pdo_mysql \
        soap \
        sockets \
        xsl \
        zip \
        gd \
        opcache \
        sodium \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY docker/php/conf.d/magento.ini /usr/local/etc/php/conf.d/magento.ini

WORKDIR /var/www/html
