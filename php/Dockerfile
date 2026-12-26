FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
        libzip-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        icu-dev \
        oniguruma-dev \
        tzdata \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_mysql \
        mysqli \
        opcache \
        zip \
        gd \
        intl \
        bcmath \
        exif \
        mbstring

COPY php.ini /usr/local/etc/php/conf.d/custom.ini

WORKDIR /var/www/html
