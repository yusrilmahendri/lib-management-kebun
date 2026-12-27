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
```

`pekerja` dan `blok_kebun` berasal langsung dari tabel shared library Panen. Foreign key lintas tabel tidak ditambahkan pada tabel master existing.
