# Images d'EVG Manager. Contexte de construction : la racine du depot.
#   dev : PHP pour le developpement, sources montees
#   app : API, worker et planificateur en production
#   web : Nginx et frontend compile en production

FROM php:8.5-fpm-alpine AS php
RUN apk add --no-cache icu-libs libjpeg-turbo libpng libpq libwebp libzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev libjpeg-turbo-dev libpng-dev libpq-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" exif gd intl pcntl pdo_pgsql zip \
    && apk del .build-deps
COPY --chmod=644 docker/php/uploads.ini /usr/local/etc/php/conf.d/zz-uploads.ini
WORKDIR /var/www/backend

FROM php AS dev
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --chmod=644 docker/php/fpm-dev.conf /usr/local/etc/php-fpm.d/zz-dev.conf
# Repertoires inscriptibles par n'importe quel utilisateur (voir APP_UID).
ENV HOME=/tmp COMPOSER_HOME=/tmp/composer
# -R : necessaire en Docker rootless, ou root designe l'utilisateur de l'hote.
CMD ["php-fpm", "-R"]

FROM php AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY backend ./
# chmod : les droits des sources dependent du poste qui construit l'image.
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && php artisan route:cache \
    && chmod -R u=rwX,go=rX .

FROM php AS app
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --chmod=644 docker/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini
COPY --chmod=644 docker/php/fpm-production.conf /usr/local/etc/php-fpm.d/zz-production.conf
# Le code appartient a root : le processus PHP ne peut ecrire que dans storage.
COPY --from=vendor /var/www/backend ./
# Le volume des photos reprend le proprietaire de ce dossier a sa creation.
RUN mkdir -p storage/app/private/gallery && chown -R www-data:www-data storage
USER www-data

FROM node:24-slim AS frontend
WORKDIR /srv/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend ./
# Adresse du code source affichee dans l'interface (AGPL, article 13).
ARG VITE_SOURCE_URL
# Serveur de cartes ; vide : OpenStreetMap.
ARG VITE_MAP_TILE_URL
ARG VITE_MAP_CREDIT
RUN npm run build && chmod -R u=rwX,go=rX dist

FROM nginx:1.30-alpine AS web
COPY --chmod=644 docker/nginx/production.conf /etc/nginx/conf.d/default.conf
# La CSP n'autorise que l'origine du serveur de cartes ; une adresse non HTTPS interrompt la construction.
ARG VITE_MAP_TILE_URL
RUN origin=$(printf '%s' "${VITE_MAP_TILE_URL:-https://tile.openstreetmap.org/}" | sed -nE 's#^(https://[A-Za-z0-9.-]+(:[0-9]+)?)/.*$#\1#p') \
    && test -n "$origin" \
    && sed -i "s#@MAP_ORIGIN@;#$origin;#" /etc/nginx/conf.d/default.conf
COPY --from=frontend /srv/frontend/dist /usr/share/nginx/html
