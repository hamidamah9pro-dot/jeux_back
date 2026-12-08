FROM php:8.2-apache

# Installer les dépendances système et extensions PHP (MySQL + PostgreSQL)
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    && docker-php-ext-install pdo pdo_mysql pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# Activer mod_rewrite pour Apache
RUN a2enmod rewrite

# Installer Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Dossier racine dans le conteneur
WORKDIR /var/www/html

# Copier composer.json / composer.lock de game/backend et installer vendor
COPY game/backend/composer.json game/backend/composer.lock* /var/www/html/game/backend/
RUN composer install \
    --working-dir=/var/www/html/game/backend \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# Copier tout le projet
COPY . /var/www/html/

# Pointer le DocumentRoot Apache sur le dossier public de l'API
# (Si create_game.php est directement dans game/backend, remplace .../game/backend/api par .../game/backend)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/game/backend/api
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}/!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Donner les droits à Apache
RUN chown -R www-data:www-data /var/www/html