# Laravel TCO Toyota

PHP 8.2+, Composer, MySQL, Apache dengan mod_rewrite. Public document root: `public`. Jangan sajikan folder aplikasi atau database/assets melalui web server.

## Instalasi baru saja
Salin .env.example menjadi .env, buat database MySQL tco_toyota, sesuaikan APP_URL dan koneksi MySQL. Dari root repository:
```sh
composer install
php artisan key:generate
php artisan migrate
php artisan tco:create-admin
php artisan tco:import-vehicles
php artisan tco:import-accessories
php artisan tco:import-merchandise
php artisan optimize:clear
```
Minimum password akun baru: 5 karakter pada APP_ENV=local; 12 karakter selain local. Jangan mengganti APP_KEY pada instalasi yang sudah ada. Untuk pembaruan, gunakan instruksi README root, bukan instalasi ulang.

## Pengelolaan
- `/admin`: administrasi; autentikasi tetap diperlukan.
- Unit, warna, foto, aksesori, SKU, varian, rincian komponen, menu, halaman dan merchandise dikelola dari admin. Hanya record aktif dan halaman terpublikasi ditampilkan di frontend.
- Menu tambahan dapat menggunakan anchor, HTTPS, path lokal atau halaman CMS. Menu nonaktif dan anak dari menu nonaktif tidak ditampilkan.
- Media Library menggunakan disk local (storage/app/private/media); route /media/{id} menyajikan gambar. Jangan unggah dokumen rahasia. Batas 5 MB, JPG/PNG/WEBP, 6000 × 6000; maksimal 10 gambar per permintaan (sesuaikan php.ini).
- Importer membaca database/data dan database/assets, memvalidasi gambar, mengabaikan entri dengan slug/key yang sudah ada, dan tidak menimpa data admin. Tidak otomatis memperbaiki gambar pada record yang sudah pernah diimpor; unggah/pilih media melalui admin jika perlu.
- 58 path gambar dari sumber awal tidak tersedia. Harga dan SKU tetap berasal dari data asli; jangan mengganti foto dengan kendaraan/warna lain. Daftar lengkap tersedia di database/reference/AUDIT.md.
- Backup MySQL dan folder media secara bersamaan. Jangan jalankan migrate:fresh, reset, atau penghapusan data untuk update.

## Uji
```sh
node tests/check-assets.mjs
php tests/catalog-smoke.php
```
Smoke test PHP memerlukan vendor Laravel dan ekstensi pdo_sqlite. Ia menggunakan SQLite in-memory yang terpisah dan storage media palsu, bukan database atau Media Library lokal. Uji manual di Laragon: buka /, pilih unit dan warna, ubah harga atau SKU di admin lalu reload detail; uji status nonaktif, merchandise, foto, dan menu CMS. Verifikasi database tco_toyota dan login admin.

## Page Builder
Manajemen Halaman menggunakan blok JSON yang dapat disusun ulang, dengan hero, teks, gambar, gambar dan teks, galeri, katalog kendaraan/merchandise, tabel, FAQ dan pemisah. Pilih gambar dari Media Library; referensi gambar tersimpan pada tabel page_block_media agar tidak dapat dihapus selama masih digunakan. Jalankan migration normal saat memperbarui. Halaman lama tetap terbuka; saat diedit, gambar cover dan teks lama dikonversi menjadi blok. Preview memakai renderer publik dan tidak menyimpan data. Simpan Draft menyembunyikan halaman (termasuk versi yang sebelumnya terbit); Publikasikan langsung menampilkan konfigurasi terbaru. Katalog Ban belum tersedia sebagai sumber data sampai modul Ban dibangun.
