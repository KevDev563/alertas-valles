FROM php:8.4-cli

# Dependencias del sistema y extensiones PHP (pgsql para Render/Postgres)
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Instalar dependencias primero (mejor cache)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

# Copiar el resto de la app
COPY . .

# Asegurar directorios de storage/cache (Laravel los necesita en runtime)
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Completar autoload/scripts de Laravel
RUN composer dump-autoload --optimize

# Render inyecta PORT
ENV PORT=8000
EXPOSE 8000

# Arranque: migraciones + seed idempotente + simulador + servidor
CMD ["sh", "-c", "php artisan migrate --force && php artisan db:seed --force && php artisan demo:simulate --loop --minutes=15 & exec php artisan serve --host=0.0.0.0 --port=${PORT:-8000}"]
