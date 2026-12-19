FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev && docker-php-ext-install zip pcntl && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
RUN chmod +x docker-entrypoint.sh
ENV APP_ENV=production APP_DEBUG=false
EXPOSE 10000
CMD ["./docker-entrypoint.sh"]
