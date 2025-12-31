FROM php:8.2-apache

# Enable common extensions (PDO MySQL)
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Copy project files to Apache web root
COPY . /var/www/html/

# If your main file is index2.php, make it the default page
RUN if [ -f /var/www/html/index2.php ] && [ ! -f /var/www/html/index.php ]; then \
      mv /var/www/html/index2.php /var/www/html/index.php; \
    fi

EXPOSE 80