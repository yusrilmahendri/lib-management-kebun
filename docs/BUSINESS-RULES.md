# Aturan Bisnis

- Upah nonpanen dihitung satu kali per pekerja per tanggal.
- `upah_harian` memiliki unique constraint pada `(pekerja_id, tanggal)`.
- Tarif historis disimpan pada transaksi upah dan tidak ikut berubah ketika tarif default pekerja berubah.
- Kehadiran menggunakan bobot 1, 0,5, atau 0.
- Upah panen berasal dari database external `detail_upah` dan tidak dihitung ulang atau dicampur ke pembayaran tunai.
- Pembayaran menggunakan database transaction dan lock untuk menolak pembayaran ganda.
- Blok hanya menjadi referensi read-only dari database Panen dan disalin sebagai snapshot ke database lokal.
