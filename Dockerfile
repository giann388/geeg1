FROM php:8.2-apache

# pdo_mysql untuk koneksi ke MySQL. fileinfo & mbstring sudah bawaan image PHP resmi.
RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini

# Jangan bocorkan versi Apache di header/halaman error.
RUN sed -ri 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/' \
        /etc/apache2/conf-available/security.conf

WORKDIR /var/www/html
COPY . .

# Code milik root dan read-only untuk Apache. Hanya storage/ (upload & log) yang boleh ditulis www-data.
RUN mkdir -p storage/uploads storage/logs \
    && chown -R root:root /var/www/html \
    && chown -R www-data:www-data storage \
    && chmod -R 750 storage
