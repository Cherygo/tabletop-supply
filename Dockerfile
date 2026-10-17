# syntax=docker/dockerfile:1
FROM php:8.4-apache-bookworm@sha256:9e811795a606ca7f8586dee48d32acf444985c19ac252d70d181cd71a4603898 AS php-base
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev libicu-dev libzip-dev libonig-dev \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" bcmath exif gd intl mbstring opcache pcntl pdo_pgsql zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY docker/release/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/release/php.ini /usr/local/etc/php/conf.d/zz-release.ini
RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
    && echo 'ServerName localhost' >> /etc/apache2/apache2.conf \
    && mkdir -p /var/run/apache2 /var/lock/apache2 \
    && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2

FROM php-base AS dependencies
COPY --from=composer:2@sha256:af98f42dfff7c68ba8d53c2164fd9fde1087b7d449514baa38c418b1f6bc4bac /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && composer check-platform-reqs --no-dev

FROM node:24-bookworm-slim@sha256:a5f4366e834695d5f363b920c104953a535d3a9864d1bdf74566a0ebe01daee5 AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build

FROM php-base AS runtime
ARG RELEASE_SHA=unversioned
LABEL org.opencontainers.image.title="Tabletop Supply" \
      org.opencontainers.image.revision=$RELEASE_SHA
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
WORKDIR /var/www/html
COPY --from=dependencies --chown=root:root /app ./
COPY --from=frontend --chown=root:root /app/public/build ./public/build
COPY --chmod=755 docker/release/entrypoint.sh /usr/local/bin/release-entrypoint
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs storage/app/public storage/app/private \
    && chown -R www-data:www-data bootstrap/cache storage \
    && ln -s /var/www/html/storage/app/public public/storage \
    && printf '%s\n' "$RELEASE_SHA" > /var/www/html/RELEASE
USER www-data
EXPOSE 8080
ENTRYPOINT ["release-entrypoint"]
CMD ["apache2-foreground"]
