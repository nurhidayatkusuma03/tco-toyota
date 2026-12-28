# TCO Toyota — Laravel foundation

Tahap awal, terpisah dari katalog statis di root agar deployment existing tidak terganggu. PHP 8.2+, Composer, MySQL. Buat database tco_toyota, lalu dari folder backend jalankan `composer install`, salin `.env.example` ke `.env`, sesuaikan kredensial, `php artisan key:generate`, `php artisan migrate`, `php artisan serve`. Endpoint `/up` untuk health check. Admin panel, autentikasi, CMS menu/halaman dan Media Library tersedia. Migrasi katalog dan integrasi katalog statis belum selesai. Jangan deploy backend sebagai aplikasi produksi pada tahap ini. Document root backend harus menunjuk ke public/.


## Media Library

Setelah menarik commit terbaru, jalankan dari `backend/`:

```sh
php artisan migrate
php artisan optimize:clear
php artisan serve
```

Buka `/admin/media` melalui akun admin. Gambar disimpan di disk Laravel `local` (default Laravel 12: `storage/app/private/media`), tetapi disajikan secara publik melalui `/media/{id}` agar dapat digunakan pada halaman website. Jangan unggah dokumen rahasia. Tidak perlu `storage:link`. Backup database dan folder penyimpanan media bersama-sama. Batas aplikasi: JPG/PNG/WEBP, 5 MB per gambar, 6000 × 6000 piksel, maksimal 10 file per permintaan. Pastikan `upload_max_filesize` minimal 5M, `post_max_size` lebih besar dari 50M bila memakai fitur batch penuh, dan `max_file_uploads` minimal 10 pada PHP Laragon. Restart server setelah konfigurasi PHP diubah.

### Uji penerimaan Media Library

- Login sebagai admin, buka Media Library, unggah JPG dan PNG sekaligus. Pastikan dua kartu tampil dan file dapat dibuka.
- Cari filename, filter kategori, edit nama/kategori/alt text, lalu ganti gambar. Pastikan URL media dengan ID yang sama menampilkan file baru.
- Coba unggah SVG, PDF, file palsu berekstensi JPG, dan gambar lebih dari 5 MB; pastikan ditolak tanpa membuat entri media.
- Buka Manajemen Halaman, pilih gambar, simpan dan publikasi. Pastikan halaman publik menampilkan gambar; hapus gambar dari Media Library saat masih terhubung harus ditolak.
- Lepaskan gambar dari halaman, hapus gambar, lalu pastikan URL gambar menghasilkan 404.
- Logout dan pastikan akses ke /admin/media dan aksi mutasi ditolak; URL gambar publik tetap bisa dibuka.
- Pastikan katalog statis di root repo tidak berubah.
