FROM php:8.2-apache

# Enable SQLite, cURL (for Google Sign-In token verification), and Apache rewrite/headers
RUN apt-get update && apt-get install -y --no-install-recommends \
        libsqlite3-dev \
        libcurl4-openssl-dev \
    && docker-php-ext-install pdo_sqlite curl \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Ensure .htaccess rules are honored
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

COPY . /var/www/html/

# Create writable data & uploads directories for SQLite and artwork submissions
RUN mkdir -p /var/www/html/uploads /data \
    && chown -R www-data:www-data /var/www/html/uploads /data \
    && chmod -R 755 /var/www/html/uploads /data

ENV ART_GALLERY_DB=/data/art_gallery.db

EXPOSE 80
CMD ["apache2-foreground"]
