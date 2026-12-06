# syntax=docker/dockerfile:1

###############################################################################
# Stage 1 — build the front-end assets (Tailwind + Alpine via Vite)
###############################################################################
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

###############################################################################
# Stage 2 — the application image (Apache + PHP 8.3)
###############################################################################
FROM php:8.3-apache

# System libraries needed by the PHP extensions installed below.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libzip-dev libicu-dev libonig-dev libpq-dev \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions used by Laravel, Dompdf, Laravel Excel and the Postgres driver.
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_pgsql mbstring gd zip intl bcmath exif opcache

# Enable the rewrite module Laravel's public/.htaccess relies on, and install
# our virtual host (DocumentRoot points at /public).
RUN a2enmod rewrite
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

# Composer.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies without the autoloader first (the application code
# is not present yet), then regenerate the autoloader once the code is copied.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist \
        --optimize-autoloader --no-scripts --no-autoloader

COPY . .
RUN composer dump-autoload --optimize

# Front-end build output from stage 1.
COPY --from=assets /app/public/build ./public/build

# Writable directories and the startup script.
RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

EXPOSE 80
CMD ["/usr/local/bin/start.sh"]
