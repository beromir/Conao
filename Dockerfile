FROM node:26.15-alpine AS asset_builder
WORKDIR /app

COPY ./package.json ./package-lock.json ./.npmrc ./
RUN npm ci

COPY ./vite.config.ts ./tsconfig.json ./
COPY ./resources ./resources
RUN npm run build


FROM dunglas/frankenphp:1.14-php8.6.0-alpine

ENV SERVER_NAME=:80

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" && \
    install-php-extensions \
        mbstring \
        tokenizer \
        xml \
        zip \
        @composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-plugins --no-scripts

COPY . ./
RUN composer run --no-plugins post-autoload-dump
COPY --from=asset_builder /app/public/build ./public/build

COPY ./Caddyfile /etc/frankenphp/Caddyfile
COPY docker/config/custom-php.ini /usr/local/etc/php/conf.d/zzz-custom-php.ini

RUN rm -rf ./docker && \
    mkdir -p /var/cache/php/opcache && \
    chmod 700 /var/cache/php/opcache

COPY ./docker-entrypoint.sh /

VOLUME /app/database/sqlite

ENTRYPOINT ["/docker-entrypoint.sh"]
