FROM composer:2 AS composer_bin

FROM php:8.5-fpm-alpine AS base

RUN apk add --no-cache \
        postgresql-libs \
        libsodium \
        fcgi \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        postgresql-dev \
        libsodium-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pgsql \
    && (php -m | grep -qi '^sodium$' || docker-php-ext-install -j"$(nproc)" sodium) \
    && (php -m | grep -qi 'opcache' || docker-php-ext-install -j"$(nproc)" opcache) \
    && apk del .build-deps \
    && rm -rf /var/cache/apk/* /tmp/*

COPY --from=composer_bin /usr/bin/composer /usr/bin/composer
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/php/zz-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html

HEALTHCHECK --interval=10s --timeout=3s --start-period=5s --retries=3 \
    CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 | grep -q pong || exit 1

FROM base AS development

EXPOSE 9000
CMD ["php-fpm"]

FROM base AS production

COPY composer.json ./
COPY src ./src
COPY config ./config
COPY routes ./routes
COPY public ./public
COPY bin ./bin

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data /var/www/html

USER www-data
EXPOSE 9000
CMD ["php-fpm"]
