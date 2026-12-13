#!/bin/sh
# Início do contêiner: porta do Render, caches do Laravel, migrations e Apache.
set -e
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/private storage/logs
chown -R www-data:www-data storage
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
exec apache2-foreground
