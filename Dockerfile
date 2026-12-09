FROM php:8.2-apache

# Install ekstensi yang dibutuhin (mysqli buat koneksi database)
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Copy semua file project ke dalam container
COPY . /var/www/html/

# Kasih permission biar Apache bisa baca file
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80