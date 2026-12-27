# Deployment cPanel

1. Upload source aplikasi ke folder di luar `public_html` jika memungkinkan.
2. Gunakan database MySQL bersama `management-panen`.
3. Salin `.env.example` menjadi `.env`, lalu atur kredensial database bersama.
4. Jalankan `composer install --no-dev --optimize-autoloader`.
5. Jalankan `php artisan key:generate`.
6. Jalankan `php artisan migrate --force`.
7. Jalankan `npm install && npm run build`.
8. Arahkan domain ke folder `public`.
9. Pastikan folder `storage` dan `bootstrap/cache` dapat ditulis proses PHP.
10. Jangan jalankan migration atau operasi tulis pada database Panen.
