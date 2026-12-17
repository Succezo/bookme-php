FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libpng-dev libjpeg-dev libfreetype6-dev \
    libzip-dev libxml2-dev \
    && docker-php-ext-install pdo_mysql mysqli mbstring zip xml curl \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd \
    && a2enmod rewrite

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html/
RUN chmod 600 /var/www/html/config/config.php 2>/dev/null || true

EXPOSE 80
CMD ["apache2-foreground"]
