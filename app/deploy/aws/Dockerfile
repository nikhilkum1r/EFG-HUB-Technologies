# syntax=docker/dockerfile:1.7

# Stage 1: Install clean production PHP dependencies fresh from composer.lock
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --prefer-dist \
    --optimize-autoloader \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --ignore-platform-reqs

# Stage 2: Build Vue 3 + Tailwind 4 + MediaPipe assets cleanly (--ignore-scripts)
FROM node:22-alpine AS assets
WORKDIR /app
ENV NODE_OPTIONS="--max-old-space-size=768"
COPY package.json package-lock.json vite.config.js ./
RUN npm ci --ignore-scripts
COPY --from=vendor /app/vendor ./vendor
COPY resources ./resources
COPY public ./public
RUN npm run build

# Stage 3: Hardened PHP 8.4 FPM runtime (non-root www-data)
FROM php:8.4-fpm-alpine AS runtime

RUN set -eux; \
    apk add --no-cache \
        freetype \
        icu-libs \
        libjpeg-turbo \
        libpng \
        libwebp \
        libzip \
        sqlite-libs \
        fcgi; \
    apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp; \
    docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        opcache \
        pdo_mysql \
        zip; \
    php -r 'foreach (["mbstring","dom","xml","intl","gd","exif","bcmath","pdo_mysql","pdo_sqlite","sqlite3","zip","fileinfo"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "MISSING EXTENSION: $ext\n"); exit(1); } }'; \
    apk del .build-deps

COPY deploy/aws/php.ini /usr/local/etc/php/conf.d/99-production.ini
COPY deploy/aws/php-fpm.conf /usr/local/etc/php-fpm.d/zz-production.conf

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build

# Ensure clean writable runtime dirs and remove stale/dev artifacts
RUN set -eux; \
    mkdir -p \
        storage/app/private/kyc \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache; \
    rm -f public/storage public/hot bootstrap/cache/*.php storage/framework/views/*.php storage/logs/*.log; \
    ln -s ../storage/app/public public/storage; \
    chown -R www-data:www-data storage bootstrap/cache; \
    chmod -R 775 storage bootstrap/cache; \
    rm -rf deploy; \
    chmod 644 artisan

USER www-data
EXPOSE 9000
CMD ["php-fpm", "-F"]

# Stage 4: Lightweight hardened Nginx image serving static + built assets
FROM nginx:alpine AS web
COPY deploy/aws/nginx-app.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
COPY --from=assets /app/public/build /var/www/html/public/build
RUN rm -f /var/www/html/public/storage /var/www/html/public/hot \
    && ln -s ../storage/app/public /var/www/html/public/storage
EXPOSE 80
