
FROM php:8.3-fpm

RUN docker-php-ext-install mysqli pdo pdo_mysql

RUN printf '%s\n' 'expose_php=Off' > /usr/local/etc/php/conf.d/security.ini

WORKDIR /var/www/html

# Copy application files into the image
COPY --chown=www-data:www-data app/ ./app/

EXPOSE 9000

CMD ["php-fpm"]
