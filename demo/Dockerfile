# syntax=docker/dockerfile:1
FROM composer:2 AS dependencies
WORKDIR /app/demo
COPY --from=calculator composer.json /app/calculator/composer.json
COPY --from=calculator src /app/calculator/src
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --optimize-autoloader

FROM php:8.2-cli-bookworm
WORKDIR /app
COPY --from=dependencies /app/demo/vendor/ ./vendor/
COPY config ./config
COPY controllers ./controllers
COPY migrations ./migrations
COPY models ./models
COPY modules ./modules
COPY views ./views
COPY web ./web
COPY yii ./yii
RUN install -d -o www-data -g www-data /app/runtime
USER www-data
EXPOSE 8080
CMD ["sh", "-c", "php yii migrate --interactive=0 && exec php -S 0.0.0.0:8080 -t web"]
