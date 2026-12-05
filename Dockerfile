FROM php:8.2-apache
RUN docker-php-ext-install mysqli \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/uploads
ENV BATCAFE_DB_CA=/etc/ssl/certs/ca-certificates.crt TRUST_PROXY=1 PORT=10000
CMD ["sh", "/var/www/html/docker/start.sh"]
