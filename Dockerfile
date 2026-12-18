# syntax=docker/dockerfile:1

# ==============================================================================
# Stage 1: Build local CSS (Tailwind) and vendor frontend libraries
# ==============================================================================
FROM node:20-alpine AS assets
WORKDIR /app

COPY package.json package-lock.json tailwind.config.js ./
RUN npm ci --ignore-scripts --no-audit --no-fund

COPY scripts/copy_vendor_assets.mjs ./scripts/copy_vendor_assets.mjs
COPY assets/src ./assets/src
COPY views ./views
COPY includes ./includes
COPY admin ./admin
COPY auth ./auth
COPY *.php ./
RUN npm run build

# ==============================================================================
# Stage 2: Install Composer production dependencies only (no PHPUnit / PHPStan)
# ==============================================================================
FROM composer:2 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --ignore-platform-reqs

# ==============================================================================
# Stage 3: Production PHP 8.3 + Apache runtime (Easypanel / Docker ready)
# ==============================================================================
FROM php:8.3-apache AS runtime

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libwebp-dev \
        libxml2-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo \
        pdo_mysql \
        mbstring \
        zip \
        gd \
        xml \
        opcache \
    && a2enmod rewrite headers deflate expires \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php-prod.ini /usr/local/etc/php/conf.d/99-evokb-prod.ini
COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/entrypoint.sh /usr/local/bin/evokb-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/evokb-entrypoint.sh \
    && chmod +x /usr/local/bin/evokb-entrypoint.sh

WORKDIR /var/www/html

COPY . /var/www/html
COPY --from=assets /app/assets/css/app.css /var/www/html/assets/css/app.css
COPY --from=assets /app/assets/vendor /var/www/html/assets/vendor
COPY --from=vendor /app/vendor /var/www/html/vendor

# Garantir RewriteBase / na raiz do container sem alterar .htaccess local do WAMP
# e preservar templates de .htaccess de segurança para volumes montados pelo Easypanel
RUN sed -i 's|^[[:space:]]*RewriteBase[[:space:]]\+/base/|RewriteBase /|' /var/www/html/.htaccess \
    && mkdir -p /usr/local/share/evokb \
        /var/www/html/logs \
        /var/www/html/uploads/avatars \
        /var/www/html/storage/cache \
        /var/www/html/storage/private_uploads \
        /var/www/html/storage/backups \
        /var/www/html/storage/temp \
    && cp /var/www/html/uploads/.htaccess /usr/local/share/evokb/uploads.htaccess \
    && cp /var/www/html/storage/.htaccess /usr/local/share/evokb/storage.htaccess \
    && rm -rf /var/www/html/docker \
    && chown -R www-data:www-data /var/www/html/logs /var/www/html/uploads /var/www/html/storage /var/www/html/config /var/www/html/install /var/www/html/.htaccess \
    && chgrp www-data /var/www/html \
    && chmod 775 /var/www/html

ENV APP_ENV=production \
    APP_HTTPS=true \
    TRUST_PROXY_PRIVATE_NET=true \
    APP_LOG_FILE=/proc/self/fd/2

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD curl -fsS http://127.0.0.1/health || exit 1

ENTRYPOINT ["/usr/local/bin/evokb-entrypoint.sh"]
CMD ["apache2-foreground"]
