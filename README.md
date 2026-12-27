# Lib Management Pekerja

Aplikasi Laravel 13 + Vue 3 + TypeScript + Inertia untuk manajemen pekerja kebun, pekerjaan harian, upah harian, dan pembayaran tunai.

## Konfigurasi

1. Gunakan database MySQL bersama `management-panen`.
2. Salin `.env.example` menjadi `.env`.
3. Atur `DB_*` untuk database MySQL bersama; jangan membuat database atau koneksi Panen terpisah.
4. Jalankan:

```bash
composer install
npm install
php artisan migrate --force
npm run build
php artisan serve
```

## Koneksi Read-only

Aplikasi pekerja langsung membaca tabel `pekerja`, `blok_kebun`, dan `detail_upah` dari database bersama. Tidak ada sinkronisasi atau duplikasi master. Migrasi aplikasi pekerja memakai tabel repository `workforce_migrations` dan tabel baru berprefix `workforce_`.

Dokumentasi tambahan tersedia di [docs/ERD.md](docs/ERD.md), [docs/BUSINESS-RULES.md](docs/BUSINESS-RULES.md), dan [docs/DEPLOYMENT-CPANEL.md](docs/DEPLOYMENT-CPANEL.md).
# lib-management-kebun
