# Roadmap v3 — Galian Pasir POS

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