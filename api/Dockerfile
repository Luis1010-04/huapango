# syntax=docker/dockerfile:1
#
# Imagen del API (Laravel 13 + PHP-FPM).
#   target "dev":  dependencias de desarrollo; el código se monta desde ./api y vendor/ vive en
#                  el volumen api-vendor (perfil "dev").
#   target "prod": imagen inmutable sin dependencias de desarrollo (perfil "evento").
# No se copian secretos: .env queda fuera por .dockerignore; la configuración llega por variables de entorno.

ARG PHP_VERSION=8.4.28
ARG ALPINE_VERSION=3.24
ARG COMPOSER_VERSION=2.11.3

FROM composer:${COMPOSER_VERSION} AS composer-bin

# ---------------------------------------------------------------------------
# base: PHP-FPM + extensiones necesarias, usuario no root
# ---------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-alpine${ALPINE_VERSION} AS base

ARG APP_UID=1000
ARG APP_GID=1000

# Extensiones: pdo_pgsql (PostgreSQL), intl (+ datos ICU completos para es-MX),
# gd (imágenes en PDF con dompdf), zip (Composer), opcache.
# fcgi aporta cgi-fcgi para el healthcheck de PHP-FPM.
RUN set -eux; \
    apk add --no-cache fcgi icu-libs icu-data-full libpq libzip libpng libjpeg-turbo freetype; \
    apk add --no-cache --virtual .build-deps $PHPIZE_DEPS icu-dev postgresql-dev libzip-dev \
        libpng-dev libjpeg-turbo-dev freetype-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" pdo_pgsql intl gd zip opcache; \
    apk del .build-deps; \
    rm -rf /tmp/* /usr/src/php*

# Usuario sin privilegios; en Linux/WSL APP_UID/APP_GID deben coincidir con el usuario del host.
RUN set -eux; \
    addgroup -g "${APP_GID}" app; \
    adduser -D -u "${APP_UID}" -G app -h /home/app -s /bin/sh app; \
    sed -i -e '/^user = /d' -e '/^group = /d' /usr/local/etc/php-fpm.d/www.conf

COPY docker/php/conf.d/zz-app.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/php/php-fpm.d/zz-app.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html
EXPOSE 9000

HEALTHCHECK --interval=10s --timeout=5s --start-period=10s --retries=5 \
    CMD SCRIPT_NAME=/fpm-ping SCRIPT_FILENAME=/fpm-ping REQUEST_METHOD=GET \
        cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q pong || exit 1

CMD ["php-fpm"]

# ---------------------------------------------------------------------------
# dev: Composer disponible, php.ini de desarrollo. El código se monta como volumen.
# ---------------------------------------------------------------------------
FROM base AS dev

RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
COPY docker/php/conf.d/zz-dev.ini "$PHP_INI_DIR/conf.d/zz-dev.ini"

ENV COMPOSER_HOME=/home/app/.composer
# Los volúmenes de caché de Composer y de vendor/ (api-vendor) heredan este dueño al crearse.
RUN install -d -o app -g app /home/app/.composer /var/www/html/vendor
USER app

# ---------------------------------------------------------------------------
# build: instala dependencias de producción y genera artefactos (OpenAPI)
# ---------------------------------------------------------------------------
FROM base AS build

COPY --from=composer-bin /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_HOME=/tmp/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --no-autoloader

COPY . .
RUN set -eux; \
    composer dump-autoload --no-dev --optimize --no-interaction; \
    php artisan l5-swagger:generate; \
    rm -rf bootstrap/cache/*.php storage/logs/*.log

# ---------------------------------------------------------------------------
# prod: imagen inmutable para el evento. Código de solo lectura (root),
# únicamente storage/ y bootstrap/cache/ escribibles por el usuario app.
# ---------------------------------------------------------------------------
FROM base AS prod

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/conf.d/zz-prod.ini "$PHP_INI_DIR/conf.d/zz-prod.ini"

COPY --from=build /var/www/html /var/www/html
RUN chown -R app:app storage bootstrap/cache

USER app
