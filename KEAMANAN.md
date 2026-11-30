# Keamanan — Galian Pasir POS

Dokumen ini merangkum **perlindungan yang sudah diterapkan** di kode dan **langkah wajib** sebelum dipakai di internet. Ini bukan sertifikasi audit penuh, tetapi review terhadap risiko umum (OWASP).

---

## Level keamanan (L1–L4)

| Level | Nama | Cocok untuk | Syarat utama |
|:-----:|------|-------------|--------------|
| **L1** | Development | Laptop sendiri, uji coba | `APP_DEBUG=true`, akun demo `password`, SQLite |
| **L2** | Aplikasi | LAN kantor, tim terpercaya | L1 + **role** per menu, CSRF, throttle login, validasi POS |
| **L3** | Produksi | Toko online / internet | L2 + **HTTPS**, `APP_DEBUG=false`, password acak, firewall VPS |
| **L4** | Ketat | Data & uang sensitif | L3 + backup off-site, rotasi password, `composer audit` rutin, akses master dibatasi |

**Posisi repositori ini:** kode siap **L2**; setelah deploy mengikuti checklist → **L3**.

---

## Row-level security (akses data per role)

Kontrol **per baris data** di aplikasi ini diterapkan lewat **otorisasi role di server** (bukan akun database terpisah per kasir). Setiap request dicek: user boleh atau tidak membuka route/fitur; jika tidak, respons **403** dan data tidak dilayani.

| Data / aksi | Admin | Owner | Master |
|-------------|:-----:|:-----:|:------:|
| Baca daftar & detail penjualan | ✓ | ✓ | ✓ |
| Buat transaksi (kasir), ubah stok, edit pelanggan | ✓ | — | ✓ |
| Laporan & export CSV | — | ✓ | ✓ |
| Lihat pelanggan (tanpa ubah) | ✓ | ✓ | ✓ |
| Tandai lunas / hapus produk | ✓ | — | ✓ |
| Halaman Master & impersonate role | — | — | ✓ (hanya user `role=master` asli) |

**Catatan:** Admin/owner yang sah memang boleh melihat **semua** transaksi (satu galangan, satu database). Pemisahan “hanya transaksi sendiri” **tidak** dipakai — yang dibatasi adalah **jenis fitur** per role, bukan filter `user_id` per baris.

Jika nanti dibutuhkan isolasi per cabang/user, perlu penambahan kolom (mis. `branch_id`) + scope query; saat ini belum ada.

---

## Yang sudah dilindungi di aplikasi

| Area | Implementasi |
|------|----------------|
| **Autentikasi** | Login session Laravel; password di-hash (`bcrypt`); logout invalidasi session |
| **Brute force login** | Batas **10 percobaan per menit** pada `POST /login` (`throttle:10,1`) |
| **CSRF** | Token pada form Blade; POS (JSON) kirim header `X-CSRF-TOKEN` |
| **Akses halaman** | Middleware `auth` + `role:...` per route; halaman Master dicek `role === master` di controller |
| **Privilege escalation** | Impersonasi “lihat sebagai” hanya user **master** asli (bukan `activeRole`) |
| **Input POS** | Harga & stok dari **database** (bukan dari klien); validasi qty, diskon, metode bayar |
| **SQL injection** | Query utama lewat Eloquent / parameter terikat; filter pakai `whereLike` dengan binding |
| **XSS** | Output Blade `{{ }}` di-escape; nama produk di kasir diisi lewat `textContent` (bukan `innerHTML`) |
| **Mass assignment** | Model pakai `$fillable` terbatas; form divalidasi per controller |
| **Rahasia** | File `.env` **tidak** masuk Git (`.gitignore`) |
| **Stok negatif** | Transaksi + koreksi stok dicegah agar stok tidak minus |
| **CI** | GitHub Actions menjalankan `php artisan test` pada push/PR |

---

## Risiko yang perlu Anda tangani (produksi)

| Risiko | Tingkat | Tindakan |
|--------|---------|----------|
| Password demo `password` setelah `db:seed` | **Tinggi** jika online | Jangan seed default di produksi; pakai `deploy/setup-ubuntu-22.04.sh` (password acak) atau ganti segera |
| `APP_DEBUG=true` | **Tinggi** | Di `.env` produksi: `APP_DEBUG=false`, `APP_ENV=production` |
| Tanpa HTTPS | **Tinggi** | Pakai skrip deploy dengan `DOMAIN` + Let's Encrypt |
| Tidak ada 2FA | Sedang | Akun master/owner kuat & jarang dipakai bersama |
| Sesi 120 menit | Rendah | Sesuaikan `SESSION_LIFETIME` jika perlu |
| Owner unduh CSV data bisnis | By design | Hanya bagi yang memang butuh role owner |
| Master bisa “lihat sebagai” admin/owner | By design | Jaga kredensial master |

---

## Checklist sebelum go-live

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_KEY` unik  
- [ ] Password kuat untuk `admin`, `owner`, `master` (bukan `password`)  
- [ ] HTTPS aktif; Nginx hanya expose 80/443 (+ SSH)  
- [ ] Database user dengan hak minimal (bukan `root` di produksi)  
- [ ] Backup database terjadwal (skrip deploy menyimpan backup lokal — salin ke storage lain)  
- [ ] Hapus `/root/galangan-login.txt` setelah password dicatat  
- [ ] `php artisan config:cache` setelah ubah `.env`  
- [ ] Perbarui dependensi: `composer update` + pantau advisory (`composer audit`)  

---

## Laporan celah keamanan

Jika Anda menemukan masalah keamanan pada **kode aplikasi galangan** ini, laporkan ke pemilik repository (issue private atau kontak pemilik repo GitHub **Bimawahy**). Jangan publikasikan exploit sebelum ada perbaikan.

---

## Kesimpulan singkat

Untuk **lingkungan lokal / demo**, aplikasi ini memakai praktik standar Laravel yang **wajar aman** (CSRF, auth, role, validasi).

Untuk **internet publik**, keamanan bergantung pada **konfigurasi server**: password kuat, debug mati, HTTPS, dan tidak memakai akun demo. Dengan checklist di atas, risiko serangan umum (login brute force, CSRF pada form web, akses route tanpa role) **sudah ditangani di kode**; sisa risiko terutama **operasional** (password lemah, debug nyala, HTTP tanpa TLS).