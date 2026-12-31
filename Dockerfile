FROM php:8.2-apache

# Verify cURL extension is already available in php:8.2-apache
RUN php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'Missing curl extension' . PHP_EOL); exit(1); }"

# Enable Apache modules and AllowOverride All for .htaccess protection
RUN a2enmod rewrite headers \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure upload directories exist and are writable by Apache
RUN mkdir -p /var/www/html/uploads/babysitters \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads \
    && chmod 644 /var/www/html/.htaccess /var/www/html/admin/.htaccess

EXPOSE 10000

CMD ["sh", "-c", "PORT=${PORT:-10000}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
