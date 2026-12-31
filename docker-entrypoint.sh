#!/bin/sh
set -e

# Configure port dynamically based on PORT environment variable (default: 80)
PORT="${PORT:-80}"

# Reconfigure Apache listening port in ports.conf and virtual host definition
sed -i "s/Listen [0-9]\+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]\+>/<VirtualHost \*:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Add ServerName localhost to suppress Apache FQDN warning if not present
if ! grep -q "ServerName" /etc/apache2/apache2.conf; then
    echo "ServerName localhost" >> /etc/apache2/apache2.conf
fi

# Ensure runtime directories exist with correct permissions for Apache www-data user
mkdir -p /var/www/html/data /var/www/html/assets/images/uploads
chown -R www-data:www-data /var/www/html/data /var/www/html/assets/images/uploads
chmod -R 775 /var/www/html/data /var/www/html/assets/images/uploads

# Execute the container command (defaults to apache2-foreground) as PID 1
if [ "$#" -eq 0 ]; then
    exec apache2-foreground
else
    exec "$@"
fi
