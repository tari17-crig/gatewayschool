# Gateway Education Services - Production Container Configuration
# PHP 8.2 with Apache, mod_rewrite, dynamic port binding, and hardened security settings
FROM php:8.2-apache

# Install required system packages
RUN apt-get update && apt-get install -y --no-install-recommends \
    libcurl4-openssl-dev \
    libonig-dev \
    ca-certificates \
    curl \
    && docker-php-ext-install -j$(nproc) curl mbstring opcache fileinfo \
    && rm -rf /var/lib/apt/lists/*

# Enable essential Apache modules
RUN a2enmod rewrite headers

# Configure Apache: Allow .htaccess overrides, suppress ServerName warning, and harden server tokens
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && echo "ServerTokens Prod" >> /etc/apache2/apache2.conf \
    && echo "ServerSignature Off" >> /etc/apache2/apache2.conf

# Ensure AllowOverride All for /var/www/html/
RUN printf "<Directory /var/www/html/>\n    AllowOverride All\n    Require all granted\n</Directory>\n" > /etc/apache2/conf-available/allow-override.conf \
    && a2enconf allow-override

# Use hardened production PHP configuration
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Apply production security and performance PHP ini settings
RUN { \
    echo 'expose_php = Off'; \
    echo 'display_errors = Off'; \
    echo 'display_startup_errors = Off'; \
    echo 'log_errors = On'; \
    echo 'error_log = /dev/stderr'; \
    echo 'upload_max_filesize = 10M'; \
    echo 'post_max_size = 12M'; \
    echo 'memory_limit = 256M'; \
} > "$PHP_INI_DIR/conf.d/production-hardening.ini"

# Set working directory to standard Apache web root
WORKDIR /var/www/html

# Copy application source code into container
COPY . /var/www/html/

# Copy and set up container entrypoint script
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

# Ensure storage directories exist with proper write permissions for Apache www-data
RUN mkdir -p /var/www/html/data /var/www/html/assets/images/uploads \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/data /var/www/html/assets/images/uploads

# Expose standard HTTP port 80 and Render container port 10000
EXPOSE 80 10000

# Health check probe for container liveness and readiness
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -f http://localhost:${PORT:-80}/health.php || exit 1

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
