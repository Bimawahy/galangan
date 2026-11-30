#!/usr/bin/env bash
# Update aplikasi di VPS setelah ada commit baru. Jalankan sebagai root: bash deploy/update.sh
set -euo pipefail
cd /var/www/galangan
git pull --ff-only
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
chown -R www-data:www-data storage bootstrap/cache
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
systemctl reload php8.2-fpm
echo "Update selesai."
