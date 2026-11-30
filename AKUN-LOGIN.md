# Akun login — Galian Pasir POS v2

Halaman login: **`/login`**  
Login memakai **username** (bukan email).

---

## Lingkungan lokal / demo (setelah `php artisan db:seed`)

Setelah menjalankan seeder, tersedia **3 akun**. Password **sama untuk semuanya** supaya mudah diingat:

| Username | Password (default) | Nama di aplikasi | Ringkasan akses |
|----------|-------------------|------------------|-----------------|
| `admin`  | `password`        | Administrator    | Kasir, produk, stok, pelanggan, surat jalan, penjualan (tanpa menu **Laporan**) |
| `owner`  | `password`        | Owner            | Dashboard, **Laporan**, **Pelanggan** (lihat), penjualan (baca saja; tanpa kasir/produk/stok) |
| `master` | `password`        | Master           | Fitur `admin` + **Laporan** + menu **Master** (bisa “lihat sebagai” role lain) |

### Cara cepat mengingat

1. **Username = peran** → ketik saja `admin`, `owner`, atau `master`.
2. **Password lokal = `password`** → satu kata untuk ketiga akun (cocok dengan petunjuk di halaman login).
3. **Urutan pentingnya**: `admin` mengoperasikan toko, `owner` melihat angka, `master` mengurus sistem.

Email di database (hanya referensi, tidak dipakai login): `admin@example.com`, `owner@example.com`, `master@example.com`.

---

## Mengubah password seed (opsional)

Di file `.env` bisa ditambahkan:

```env
SEED_PASSWORD=password-andamu
```

Lalu jalankan ulang:

```bash
php artisan db:seed
```

Nilai `SEED_PASSWORD` dipakai untuk ketiga user di atas.

---

## Membuat / mengisi ulang akun

```bash
php artisan migrate --seed
# atau hanya user + produk demo:
php artisan db:seed
```

### Owner / master tidak bisa login?

Biasanya password di database **belum disamakan** dengan `admin` (misalnya setelah upgrade v2 tanpa seed ulang). Reset **hanya akun** (produk tidak diubah):

```bash
php artisan galangan:reset-akun
```

Lalu coba lagi: `owner` / `password` dan `master` / `password`.

---

## Server produksi (Ubuntu / skrip deploy)

Di server, password **bukan** `password`. Skrip `deploy/setup-ubuntu-22.04.sh` membuat user `admin`, `owner`, dan `master` dengan **password acak**, biasanya dicatat di:

```
/root/galangan-login.txt
```

Setelah disalin ke tempat aman, file itu sebaiknya **dihapus** dari server. Lihat juga [deploy/PANDUAN.md](deploy/PANDUAN.md).

---

> **Keamanan:** Jangan commit password produksi ke git. File ini mendokumentasikan default **development**; ganti password di lingkungan yang bisa diakses publik.