# Cineprogram application image (php-fpm). Used by app, queue, scheduler and reverb services.
FROM composer:2 AS vendor
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs

FROM node:22-alpine AS assets
WORKDIR /app
COPY backend/package*.json ./
RUN npm ci --no-audit --no-fund
COPY backend/ ./
COPY --from=vendor /app/vendor/tightenco/ziggy ./vendor/tightenco/ziggy
RUN npm run build

FROM php:8.3-fpm-alpine AS app
RUN apk add --no-cache icu-libs libzip libpng libjpeg-turbo freetype libwebp tzdata \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS icu-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev libwebp-dev linux-headers \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j$(nproc) pdo_mysql intl zip gd exif pcntl bcmath opcache \
 && pecl install redis && docker-php-ext-enable redis \
 && apk del .build
ENV TZ=Asia/Tehran
COPY deploy/php/php.ini /usr/local/etc/php/conf.d/zz-cineprogram.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY backend/ ./
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev \
 && mkdir -p storage/framework/{cache,sessions,views} storage/app/public bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

COPY deploy/php/entrypoint.sh /usr/local/bin/cineprogram-entrypoint
RUN chmod +x /usr/local/bin/cineprogram-entrypoint
ENTRYPOINT ["cineprogram-entrypoint"]
CMD ["php-fpm"]
