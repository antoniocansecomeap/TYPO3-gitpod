# TYPO3 v13 application image (PHP 8.4 + Apache)
#
# Build from the project root so the whole codebase is the build context:
#   docker build -f docker/Dockerfile -t typo3-gitpod .
FROM php:8.4-apache

# --- System libraries required by the PHP extensions below ---
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libwebp-dev \
        graphicsmagick \
    && rm -rf /var/lib/apt/lists/*

# --- PHP extensions required/recommended by TYPO3 v13 ---
RUN docker-php-ext-configure gd --with-jpeg --with-freetype --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        gd \
        intl \
        mysqli \
        pdo_mysql \
        zip \
        exif \
        opcache

# --- Composer (copied from the official image) ---
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# --- PHP + Apache configuration ---
COPY docker/php/php.ini "$PHP_INI_DIR/conf.d/zz-typo3.ini"
COPY docker/apache/vhost.conf /etc/apache2/sites-available/000-default.conf

RUN a2enmod rewrite headers expires

# Document root points at the TYPO3 public/ folder.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
WORKDIR /var/www/html

# Bring the application source into the image (overridden by bind mounts in
# docker-compose, but makes the plain `docker run` path self-contained).
COPY . /var/www/html

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
