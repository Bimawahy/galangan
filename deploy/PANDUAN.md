# Deploy Galangan ke VPS Ubuntu 22.04

Spesifikasi awal yang disarankan: 2 vCPU, 4 GB RAM, SSD 40 GB. Stack: Nginx, PHP 8.2-FPM, PostgreSQL.

## 1. Ambil kode (repo private, pakai deploy key)
Di VPS sebagai root:
```bash
ssh-keygen -t ed25519 -N "" -f ~/.ssh/galangan_deploy
cat ~/.ssh/galangan_deploy.pub     # salin ke GitHub: repo galangan > Settings > Deploy keys (read-only)
printf 'Host github.com\n  IdentityFile ~/.ssh/galangan_deploy\n' >> ~/.ssh/config
apt-get update && apt-get install -y git
git clone git@github.com:Bimawahy/galangan.git /var/www/galangan
```

## 2. Jalankan setup
```bash
cd /var/www/galangan
bash deploy/setup-ubuntu-22.04.sh                                    # tanpa domain: HTTP lewat IP
DOMAIN=toko.contoh.com EMAIL=anda@mail.com bash deploy/setup-ubuntu-22.04.sh   # dengan HTTPS
```
Untuk HTTPS, DNS domain harus sudah mengarah ke IP VPS.

Skrip membuat database `galangan` dengan password acak (disimpan di `.env`), user `admin`, `owner`, `master` dengan password acak di `/root/galangan-login.txt`, konfigurasi Nginx, firewall (SSH + web), dan backup harian ke `/var/backups/galangan` (simpan 14 hari).

## 3. Setelah itu
- Catat password dari `/root/galangan-login.txt`, lalu hapus file itu.
- Backup masih di VPS yang sama. Salin keluar secara berkala (`scp` atau rclone) supaya aman kalau VPS hilang.
- Update aplikasi setelah push commit baru: `bash /var/www/galangan/deploy/update.sh`
- Setelah mengubah `.env`, jalankan `sudo -u www-data php artisan config:cache`.
- Halaman `/master` (login sebagai master) menunjukkan status sistem.
