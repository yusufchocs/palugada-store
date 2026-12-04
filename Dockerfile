# Image untuk hosting di Render (bisa juga di hosting Docker lain).
# Langkah lengkapnya ada di HOSTING.md.
#
#  - Tahap "build": memasang paket PHP dan JavaScript, lalu membuat file
#    tampilan (npm run build).
#  - Tahap terakhir: image yang benar-benar dijalankan, berisi Apache + PHP
#    dan hasil dari tahap build, tanpa Node dan tanpa paket untuk developer.

# ---------------------------------------------------------------------------
# Dasar: PHP 8.5 dengan Apache, ditambah driver database PostgreSQL (Supabase).
# ---------------------------------------------------------------------------
FROM php:8.5-apache AS base

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# ---------------------------------------------------------------------------
# Tahap build. Plugin Wayfinder menjalankan "php artisan" saat build
# tampilan, jadi PHP dan Node ada di tahap yang sama.
# ---------------------------------------------------------------------------
FROM base AS build

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY --from=node:24-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

WORKDIR /app

# Paket dipasang sebelum kode disalin, supaya build berikutnya lebih cepat
# selama composer.lock dan package-lock.json tidak berubah.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && npm run build \
    && rm -rf node_modules

# ---------------------------------------------------------------------------
# Image yang dijalankan.
# ---------------------------------------------------------------------------
FROM base

# Pengaturan PHP untuk server produksi, ditambah batas upload foto.
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/palugada.ini"

# Apache membuka folder public/, memakai .htaccess Laravel, dan mendengarkan
# port dari variabel PORT (Render memakai 10000).
ENV PORT=10000
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite headers \
    && sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf

WORKDIR /var/www/html
COPY --from=build /app /var/www/html
# Kode program hanya bisa dibaca oleh Apache. Yang boleh ditulis hanya folder
# storage dan bootstrap/cache.
RUN chown -R www-data:www-data storage bootstrap/cache

COPY docker/start.sh /usr/local/bin/start-palugada
RUN chmod +x /usr/local/bin/start-palugada

EXPOSE 10000
CMD ["start-palugada"]
