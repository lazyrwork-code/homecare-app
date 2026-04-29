# -------------------------------
# Stage: builder (composer + node)
# -------------------------------
FROM php:8.3-fpm AS builder

ENV DEBIAN_FRONTEND=noninteractive
WORKDIR /var/www/html

# system deps needed for composer/php extensions + build
RUN apt-get update && apt-get install -y --no-install-recommends \
    git curl unzip ca-certificates \
    build-essential pkg-config autoconf libtool \
    libpng-dev libjpeg62-turbo-dev libfreetype-dev libwebp-dev libxpm-dev \
    libzip-dev libxml2-dev libpq-dev libonig-dev \
  && rm -rf /var/lib/apt/lists/*

# install composer (from official image)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install Node (22.x) for frontend build
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
  && apt-get update && apt-get install -y nodejs \
  && rm -rf /var/lib/apt/lists/*

# Copy dependency manifests (cache these layers)
COPY composer.json composer.lock package.json package-lock.json* ./

# Disable DB usage during composer installs (avoid artisan running)
ENV APP_ENV=production \
    DB_CONNECTION=null \
    CACHE_DRIVER=array \
    SESSION_DRIVER=array \
    QUEUE_CONNECTION=sync \
    COMPOSER_ALLOW_SUPERUSER=1

# Prevent composer from running post-install scripts that call artisan
RUN composer install --no-dev --prefer-dist --no-scripts --no-interaction --optimize-autoloader --ignore-platform-reqs

# Install node deps
RUN npm install --legacy-peer-deps

# Copy app sources now (fresh files)
COPY . .

# Fix git safe dir (if repo mounted during CI)
RUN git config --global --add safe.directory /var/www/html || true

# If you use wayfinder, disable it at build-time to avoid php artisan calls
# Set VITE_WAYFINDER_DISABLE=true here or via build args when running docker build
ARG VITE_WAYFINDER_DISABLE=true
ENV VITE_WAYFINDER_DISABLE=${VITE_WAYFINDER_DISABLE}

# Fake an in-memory DB so Wayfinder won't crash
ENV DB_CONNECTION=sqlite \
    DB_DATABASE=:memory:

# Build frontend
RUN npm run build

# Generate optimized autoload (no scripts)
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --ignore-platform-reqs

# Note: do NOT run php artisan commands that require DB here. Entrypoint will handle runtime tasks.

# -------------------------------
# Stage: php runtime (php-fpm)
# -------------------------------
FROM php:8.3-fpm AS php

ENV DEBIAN_FRONTEND=noninteractive
WORKDIR /var/www/html

# Install runtime packages & extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    locales \
    libpng-dev libjpeg62-turbo-dev libfreetype-dev libwebp-dev libxpm-dev \
    libzip-dev libxml2-dev libpq-dev libonig-dev \
  && sed -i '/en_US.UTF-8/s/^# //g' /etc/locale.gen && \
    echo "id_ID.UTF-8 UTF-8" >> /etc/locale.gen && \
    locale-gen \
  && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
  && docker-php-ext-install pdo pdo_mysql mbstring zip gd \
  && rm -rf /var/lib/apt/lists/*

# OPcache setup
RUN { \
  echo 'opcache.memory_consumption=128'; \
  echo 'opcache.interned_strings_buffer=8'; \
  echo 'opcache.max_accelerated_files=10000'; \
  echo 'opcache.revalidate_freq=0'; \
  echo 'opcache.validate_timestamps=0'; \
  echo 'opcache.fast_shutdown=1'; \
  echo 'opcache.enable_cli=1'; \
} > /usr/local/etc/php/conf.d/opcache-optimized.ini

ENV LANG=id_ID.UTF-8 \
    LANGUAGE=id_ID:id \
    LC_ALL=id_ID.UTF-8

# copy built app from builder
COPY --from=builder /var/www/html /var/www/html

# copy entrypoint
COPY docker/docker-entrypoint-php.sh /usr/local/bin/docker-entrypoint-php.sh
RUN chmod +x /usr/local/bin/docker-entrypoint-php.sh

# use non-root user for runtime files permissions if you want (optional)
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache || true

EXPOSE 9000
ENTRYPOINT ["/usr/local/bin/docker-entrypoint-php.sh"]
CMD ["php-fpm"]

# -------------------------------
# Stage: nginx (final webserver)
# -------------------------------
FROM nginx:1.25-alpine AS nginx

# copy nginx conf from repo
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf

# copy app (public assets + PHP files) from php stage
COPY --from=php /var/www/html /var/www/html

# create storage symlink
RUN ln -s /var/www/html/storage/app/public /var/www/html/public/storage

EXPOSE 8282
CMD ["nginx", "-g", "daemon off;"]
