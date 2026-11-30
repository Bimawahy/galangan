#!/usr/bin/env bash
# Setup server Galangan di Ubuntu 22.04 (Nginx + PHP 8.2-FPM + PostgreSQL). Jalankan sebagai root,
# setelah kode ada di /var/www/galangan. DOMAIN dan EMAIL opsional (tanpa DOMAIN = HTTP lewat IP).
#   DOMAIN=toko.contoh.com EMAIL=anda@mail.com bash deploy/setup-ubuntu-22.04.sh
set -euo pipefail

APP=/var/www/galangan
DOMAIN=${DOMAIN:-}
EMAIL=${EMAIL:-}
DB=galangan
DBUSER=galangan
ENVF=$APP/.env
CRED=/root/galangan-login.txt

[ "$(id -u)" = 0 ] || { echo "Jalankan sebagai root."; exit 1; }
[ -f "$APP/artisan" ] || { echo "Kode belum ada di $APP (clone repo dulu)."; exit 1; }
{ [ -z "$DOMAIN" ] || [ -n "$EMAIL" ]; } || { echo "Isi EMAIL untuk sertifikat HTTPS."; exit 1; }
export DEBIAN_FRONTEND=noninteractive
cd "$APP"

echo "== Paket sistem"
apt-get update
apt-get install -y software-properties-common curl unzip git ufw fail2ban nginx postgresql
add-apt-repository -y ppa:ondrej/php   # Ubuntu 22.04 hanya punya PHP 8.1, project butuh >= 8.2
apt-get update
apt-get install -y php8.2-fpm php8.2-cli php8.2-pgsql php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip php8.2-bcmath php8.2-intl
[ -z "$DOMAIN" ] || apt-get install -y certbot python3-certbot-nginx

echo "== Composer"
if ! command -v composer >/dev/null; then
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  [ "$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")" = "$(curl -fsSL https://composer.github.io/installer.sig)" ] \
    || { echo "Checksum Composer tidak cocok, berhenti."; exit 1; }
  php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
  rm /tmp/composer-setup.php
fi

echo "== Database dan .env"
setenv() { if grep -q "^$1=" "$ENVF"; then sed -i "s|^$1=.*|$1=$2|" "$ENVF"; else echo "$1=$2" >> "$ENVF"; fi; }
if [ ! -f "$ENVF" ]; then
  DBPASS=$(openssl rand -hex 16)
  sudo -u postgres psql -v ON_ERROR_STOP=1 <<SQL
CREATE USER $DBUSER WITH PASSWORD '$DBPASS';
CREATE DATABASE $DB OWNER $DBUSER;
SQL
  cp .env.example "$ENVF"
  setenv APP_NAME Galangan
  setenv APP_ENV production
  setenv APP_DEBUG false
  setenv LOG_LEVEL warning
  setenv DB_CONNECTION pgsql
  setenv DB_HOST 127.0.0.1
  setenv DB_PORT 5432
  setenv DB_DATABASE "$DB"
  setenv DB_USERNAME "$DBUSER"
  setenv DB_PASSWORD "$DBPASS"
  if [ -n "$DOMAIN" ]; then
    setenv APP_URL "https://$DOMAIN"
    setenv SESSION_SECURE_COOKIE true
  else
    setenv APP_URL "http://$(hostname -I | awk '{print $1}')"
  fi
else
  echo ".env sudah ada, dipakai apa adanya (database tidak dibuat ulang)."
fi
chgrp www-data "$ENVF" && chmod 640 "$ENVF"

echo "== Aplikasi"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction
# Kode dimiliki root; www-data hanya boleh menulis storage dan cache.
chown -R www-data:www-data storage bootstrap/cache
art() { sudo -u www-data php artisan "$@"; }
grep -q '^APP_KEY=.\+' "$ENVF" || art key:generate --force
art migrate --force

if [ "$(sudo -u postgres psql -tAc 'select count(*) from users' "$DB")" = 0 ]; then
  : > "$CRED"; chmod 600 "$CRED"
  for r in admin owner master; do
    P=$(openssl rand -hex 6)
    sudo -u www-data env R="$r" P="$P" php -r 'require "vendor/autoload.php"; $a = require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $r = getenv("R"); App\Models\User::create(["username" => $r, "name" => ucfirst($r), "email" => "$r@example.com", "password" => getenv("P"), "role" => $r]);'
    echo "$r : $P" >> "$CRED"
  done
  echo "Login awal disimpan di $CRED (hapus setelah dicatat)."
fi
art config:cache && art route:cache && art view:cache

echo "== Nginx"
rm -f /etc/nginx/sites-enabled/default
cat > /etc/nginx/sites-available/galangan <<NGINX
server {
    listen 80;
    server_name ${DOMAIN:-_};
    root $APP/public;
    index index.php;
    client_max_body_size 10M;
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
NGINX
ln -sf /etc/nginx/sites-available/galangan /etc/nginx/sites-enabled/galangan
nginx -t && systemctl reload nginx

echo "== Firewall dan backup"
SSHP=$(ss -tlnp | awk '/sshd/ {n=split($4, a, ":"); print a[n]; exit}')
ufw allow "${SSHP:-22}/tcp"
ufw allow 'Nginx Full'
ufw --force enable
cat > /etc/cron.daily/galangan-backup <<'CRON'
#!/bin/sh
mkdir -p /var/backups/galangan
sudo -u postgres pg_dump -Fc galangan > /var/backups/galangan/galangan-$(date +%F).dump
find /var/backups/galangan -name '*.dump' -mtime +14 -delete
CRON
chmod +x /etc/cron.daily/galangan-backup

if [ -n "$DOMAIN" ]; then
  certbot --nginx -d "$DOMAIN" -m "$EMAIL" --agree-tos --non-interactive --redirect \
    || echo "Certbot gagal: pastikan DNS $DOMAIN mengarah ke IP VPS ini, lalu jalankan ulang skrip."
fi
echo "Selesai. Buka ${DOMAIN:+https://$DOMAIN}${DOMAIN:-http://$(hostname -I | awk '{print $1}')}"
