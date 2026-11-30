# Galian Pasir POS v2

Aplikasi kasir (POS) untuk galian pasir berbasis **Laravel**. Mendukung peran **admin** (operasional), **owner** (pantau laporan & pelanggan), dan **master** (akses penuh + cek sistem).

| | |
|---|---|
| **Level keamanan (standar kode)** | **L2 — Aplikasi** (auth, CSRF, role, validasi input) |
| **Row-level security** | **Role-based** — akses data mengikuti route & menu per role (bukan satu user melihat semua fitur) |
| **Level target (internet / produksi)** | **L3 — Produksi** setelah checklist di [KEAMANAN.md](KEAMANAN.md) (HTTPS, debug mati, password kuat) |

## Fitur utama

- Kasir (POS), diskon, pelanggan otomatis dari nama di kasir  
- Produk & stok, riwayat stok (masuk / koreksi / keluar saat jual)  
- Penjualan, struk, surat jalan, pelunasan tempo  
- Laporan periode + unduh **CSV** (format Excel Indonesia)  
- Pembatasan menu dan route per role  

## Persyaratan

| Komponen | Versi |
|----------|--------|
| PHP | 8.2+ (ekstensi: `mbstring`, `pdo`, `openssl`, `fileinfo`, `sqlite3` atau driver DB lain) |
| Composer | 2.x |
| Database | SQLite (dev) atau MySQL / PostgreSQL (produksi) |

---

## Menjalankan di komputer (lokal)

### 1. Clone repository

```bash
git clone https://github.com/Bimawahy/galangan.git
cd galangan
```

### 2. Instal dependensi

```bash
composer install
```

### 3. Konfigurasi environment

```bash
cp .env.example .env
php artisan key:generate
```

Untuk SQLite (default di `.env.example`), pastikan file database ada:

```bash
# Windows (PowerShell) — jika belum ada database/database.sqlite
New-Item -ItemType File -Path database\database.sqlite -Force
```

Atau ubah `.env` untuk MySQL/PostgreSQL (`DB_CONNECTION`, `DB_HOST`, dll.).

### 4. Migrasi dan data awal

```bash
php artisan migrate --seed
```

Ini membuat tabel, produk contoh, dan user `admin` / `owner` / `master`.

### 5. Jalankan server

```bash
php artisan serve
```

Buka browser: **http://127.0.0.1:8000** → halaman login.

### Akun demo

Lihat **[AKUN-LOGIN.md](AKUN-LOGIN.md)** (username & password lokal, cara reset).

Reset password demo tanpa mengubah produk:

```bash
php artisan galangan:reset-akun
```

### Menjalankan tes otomatis

```bash
php artisan test
```

---

## Deploy ke server (produksi)

Panduan lengkap: **[deploy/PANDUAN.md](deploy/PANDUAN.md)** (Ubuntu 22.04, Nginx, PostgreSQL, HTTPS).

Ringkas setelah clone di VPS:

```bash
bash deploy/setup-ubuntu-22.04.sh
# atau dengan domain + SSL:
DOMAIN=toko.anda.com EMAIL=anda@mail.com bash deploy/setup-ubuntu-22.04.sh
```

Update setelah `git push` baru:

```bash
bash deploy/update.sh
```

---

## Struktur peran (ringkas)

| Menu / fitur | Admin | Owner | Master | Level akses data |
|--------------|:-----:|:-----:|:------:|----------------|
| Kasir, produk, stok, surat jalan | ✓ | — | ✓ | Tulis stok & jual |
| Penjualan (lihat) | ✓ | ✓ | ✓ | Baca semua transaksi |
| Laporan + CSV | — | ✓ | ✓ | Agregat periode |
| Pelanggan (owner: lihat saja) | ✓ (edit) | ✓ | ✓ (edit) | Baca / ubah master data |
| Stok menipis di dashboard | — | ✓ | ✓ | Baca stok (dashboard) |
| Halaman Master | — | — | ✓ | Sistem & impersonate |

---

## Keamanan

Ringkasan proteksi dan checklist produksi ada di **[KEAMANAN.md](KEAMANAN.md)**.

Aplikasi ini memakai **CSRF**, **session login**, **throttle login**, **validasi input**, dan **middleware role** pada route sensitif. Untuk internet publik, wajib ganti password default, matikan `APP_DEBUG`, dan pakai **HTTPS** (lihat file keamanan di atas).

---

## Lisensi

Proyek aplikasi kasir ini; framework Laravel berlisensi [MIT](https://opensource.org/licenses/MIT).