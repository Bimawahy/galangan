# Roadmap v3 — Galian Pasir POS

## Satu kantor saja (kebanyakan pemakaian)

Galangan dengan **satu lokasi** tidak perlu mengatur cabang manual. Sistem otomatis memakai cabang **Pusat** (`PST`):

- Semua admin terhubung ke cabang itu (di belakang layar, untuk keamanan data).
- Di tampilan **tidak ada** kolom “Cabang” selama hanya ada satu cabang di database.
- Operasional sama seperti v2; Anda cukup pakai kasir & laporan seperti biasa.

Fitur multi-cabang di bawah **opsional** — baru berguna jika nanti buka lokasi kedua.

## Sudah ada (v3.0 — fondasi)

- [x] Tabel **cabang** (`branches`)
- [x] Admin terikat **`branch_id`**; owner/master tanpa cabang (lihat semua)
- [x] Penjualan & laporan memakai **scope cabang** untuk admin
- [x] **403** jika admin membuka transaksi cabang lain
- [x] Stok keluar / mutasi stok mencatat `branch_id`

## Rencana berikutnya

| Fase | Fitur |
|------|--------|
| v3.1 | UI kelola cabang (master), assign admin ke cabang |
| v3.2 | Stok **per cabang** (bukan satu angka global) |
| v3.3 | Filter laporan & CSV per cabang untuk owner |
| v3.4 | (Opsional) kebijakan PostgreSQL RLS di server |

Jalankan migrasi setelah pull:

```bash
php artisan migrate
php artisan db:seed   # atau galangan:reset-akun
```