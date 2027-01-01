# ERD Database shared management-panen

```mermaid
erDiagram
  PEKERJA_SHARED ||--o| WORKFORCE_PROFIL_PEKERJA : memiliki
  PEKERJA_SHARED ||--o{ WORKFORCE_PENUGASAN_PEKERJA : ditugaskan
  PEKERJA_SHARED ||--o{ WORKFORCE_UPAH_HARIAN : menerima
  PEKERJA_SHARED ||--o{ WORKFORCE_RIWAYAT_TARIF : memiliki
  WORKFORCE_JENIS_PEKERJAAN ||--o{ WORKFORCE_PEKERJAAN : mengelompokkan
  WORKFORCE_PEKERJAAN ||--o{ WORKFORCE_PEKERJAAN_BLOK : memiliki
  WORKFORCE_PEKERJAAN ||--o{ WORKFORCE_PENUGASAN_PEKERJA : memiliki
  BLOK_KEBUN_SHARED ||--o{ WORKFORCE_PEKERJAAN_BLOK : digunakan
  WORKFORCE_PENUGASAN_PEKERJA }o--o{ WORKFORCE_PEKERJAAN_BLOK : workforce_penugasan_blok
  WORKFORCE_UPAH_HARIAN ||--o{ WORKFORCE_DETAIL_PEMBAYARAN : dibayar
  WORKFORCE_PEMBAYARAN ||--o{ WORKFORCE_DETAIL_PEMBAYARAN : memuat
  WORKFORCE_KATEGORI_BIAYA ||--o{ WORKFORCE_BIAYA_OPERASIONAL : mengelompokkan
  WORKFORCE_BIAYA_OPERASIONAL }o--o{ BLOK_KEBUN_SHARED : workforce_biaya_operasional_blok
  WORKFORCE_BIAYA_OPERASIONAL }o--o{ WORKFORCE_PEKERJAAN : workforce_biaya_operasional_pekerjaan
```

`pekerja` dan `blok_kebun` berasal langsung dari tabel shared library Panen. Foreign key lintas tabel tidak ditambahkan pada tabel master existing.

`workforce_biaya_operasional` menyimpan pengeluaran nonpanen. Kaitan ke blok dan pekerjaan memakai tabel relasi workforce terpisah; satu pengeluaran tetap dihitung satu kali meskipun memiliki beberapa kaitan. Kategori, transaksi, dan riwayat operasional baru tidak mengubah tabel bisnis aplikasi Panen.
