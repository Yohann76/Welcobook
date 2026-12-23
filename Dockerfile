# syntax=docker/dockerfile:1
# Image de production. La même image sert l'application web, le worker et le planificateur :
#   web          : commande par défaut (port 8080, HTTP ; le HTTPS est géré par le proxy)
#   worker       : php artisan queue:work --tries=3
#   planificateur: php artisan schedule:work

FROM dunglas/frankenphp:1-php8.5 AS base
RUN install-php-extensions intl pcntl pdo_pgsql zip
RUN install-php-extensions exif gd
WORKDIR /app

# --- Dépendances PHP, sans les outils de développement ---
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev

# --- Assets front. PHP est nécessaire : Wayfinder génère les routes TypeScript au build. ---
FROM vendor AS assets
COPY --from=node:22-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:22-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm
RUN npm ci && npm run build

# --- Image finale : ni Composer, ni Node ---
FROM base AS production
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr SERVER_NAME=:8080
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'upload_max_filesize=5M\npost_max_size=8M\n' > "$PHP_INI_DIR/conf.d/welcobook-uploads.ini"
COPY --from=vendor /app /app
COPY --from=assets /app/public /app/public
# Seuls ces dossiers sont modifiables par l'utilisateur sans privilèges.
RUN chown -R www-data:www-data storage bootstrap/cache /data /config
USER www-data
EXPOSE 8080
HEALTHCHECK CMD curl --fail --silent http://localhost:8080/up || exit 1
