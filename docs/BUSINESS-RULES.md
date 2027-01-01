# Aturan Bisnis

- Upah nonpanen dihitung satu kali per pekerja per tanggal.
- `upah_harian` memiliki unique constraint pada `(pekerja_id, tanggal)`.
- Tarif historis disimpan pada transaksi upah dan tidak ikut berubah ketika tarif default pekerja berubah.
- Kehadiran menggunakan bobot 1, 0,5, atau 0.
- Upah panen berasal dari database external `detail_upah` dan tidak dihitung ulang atau dicampur ke pembayaran tunai.
- Pembayaran menggunakan database transaction dan lock untuk menolak pembayaran ganda.
- Blok hanya menjadi referensi read-only dari database Panen dan disalin sebagai snapshot ke database lokal.
- Biaya operasional nonpanen disimpan hanya pada tabel `workforce_*`; transaksi dapat dibuat tanpa pekerjaan atau blok terkait.
- Satu transaksi biaya dapat terkait ke beberapa blok dan pekerjaan, tetapi nominalnya dihitung satu kali. Jika tidak ada dasar alokasi, laporan menampilkannya sebagai biaya umum atau biaya bersama yang belum dialokasikan.
- Biaya pekerjaan kebun adalah upah nonpanen ditambah biaya operasional. Upah panen tidak termasuk dalam penjumlahan ini.
- Pengeluaran kas aktual hanya menjumlahkan upah yang benar-benar dibayar dan biaya operasional berstatus sudah dibayar. Biaya operasional tunai berstatus sudah dibayar secara default.
- Pembatalan biaya memakai soft delete dan setiap penambahan, perubahan, atau pembatalan disimpan di riwayat workforce.
