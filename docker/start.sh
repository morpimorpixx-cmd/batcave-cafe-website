#!/bin/sh
set -e
# Render tells the container which port to listen on.
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
# Creates or upgrades the tables. Safe to run on every start.
php /var/www/html/database/migrate.php
exec apache2-foreground
