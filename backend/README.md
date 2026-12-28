# TCO Toyota — Laravel foundation

Tahap awal, terpisah dari katalog statis di root agar deployment existing tidak terganggu. PHP 8.2+, Composer, MySQL. Buat database tco_toyota, lalu dari folder backend jalankan `composer install`, salin `.env.example` ke `.env`, sesuaikan kredensial, `php artisan key:generate`, `php artisan migrate`, `php artisan serve`. Endpoint `/up` untuk health check. Belum ada admin panel, authentication, migrasi katalog, atau integrasi frontend. Jangan deploy backend sebagai aplikasi produksi pada tahap ini. Document root backend harus menunjuk ke public/.
