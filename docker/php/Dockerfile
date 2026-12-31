# Image PHP de developpement. L'image de production sera ajoutee avec l'epic 7.
FROM php:8.5-fpm-alpine

RUN apk add --no-cache icu-libs libpq libzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libpq-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" intl pcntl pdo_pgsql zip \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY fpm-dev.conf /usr/local/etc/php-fpm.d/zz-dev.conf

# Repertoires inscriptibles par n'importe quel utilisateur (voir APP_UID).
ENV HOME=/tmp COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/backend

# -R : necessaire en Docker rootless, ou root designe l'utilisateur de l'hote.
CMD ["php-fpm", "-R"]
