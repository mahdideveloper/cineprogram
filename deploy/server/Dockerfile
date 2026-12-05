# Image for servers without access to foreign package registries (Iran).
# vendor/ and public/build come prebuilt from the GitHub release "bundle-<commit>" (install.sh unpacks them
# into backend/ before building). Only Alpine packages are fetched, from an Iranian mirror.
FROM php:8.3-fpm-alpine
ARG ALPINE_MIRROR=https://mirror.arvancloud.ir/alpine
RUN if [ -n "$ALPINE_MIRROR" ]; then sed -i -E "s#https?://[^/]+/alpine#${ALPINE_MIRROR}#g" /etc/apk/repositories; fi \
 && apk add --no-cache icu-libs libzip libpng libjpeg-turbo freetype libwebp tzdata \
 && apk add --no-cache --virtual .build $PHPIZE_DEPS icu-dev libzip-dev libpng-dev libjpeg-turbo-dev freetype-dev libwebp-dev linux-headers \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install -j$(nproc) pdo_mysql intl zip gd exif pcntl bcmath opcache \
 && apk del .build
ENV TZ=Asia/Tehran
COPY deploy/php/php.ini /usr/local/etc/php/conf.d/zz-cineprogram.ini

WORKDIR /var/www/html
COPY backend/ ./
RUN test -f vendor/autoload.php && test -f public/build/manifest.json \
 && rm -f bootstrap/cache/*.php public/hot \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/app/public storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

COPY deploy/php/entrypoint.sh /usr/local/bin/cineprogram-entrypoint
RUN chmod +x /usr/local/bin/cineprogram-entrypoint
ENTRYPOINT ["cineprogram-entrypoint"]
CMD ["php-fpm"]
