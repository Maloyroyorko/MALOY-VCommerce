FROM php:8.4-fpm-alpine
RUN docker-php-ext-install pdo_mysql && addgroup -g 10001 app && adduser -D -u 10001 -G app app
WORKDIR /var/www/html
COPY --chown=app:app . .
RUN mkdir -p storage/logs storage/cache storage/private && chown -R app:app storage && chmod -R 750 storage
USER app
EXPOSE 9000
CMD ["php-fpm","-F"]
