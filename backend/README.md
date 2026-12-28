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

## Manajemen Unit Kendaraan

Dari folder `backend/` jalankan:

```sh
php artisan migrate
php artisan tco:import-vehicles
php artisan optimize:clear
```

Impor awal menggunakan snapshot 17 model dan 46 entri warna dari katalog statis saat modul dibuat. Script membaca foto dari folder `assets/` di root repo, memvalidasi format/ukuran, menyimpan salinan melalui disk local Media Library, serta melewati gambar yang hilang atau tidak valid dengan peringatan. Gambar identik menggunakan satu record media. Slug unit yang sudah terdaftar dilewati tanpa menimpa perubahan admin. Jika ada file yang belum tersedia, unggah melalui Media Library dan pilih foto di form edit. Grade diimpor hanya dari label eksplisit pada part yang tersedia; daftar tersebut belum tentu mewakili semua grade kendaraan dan perlu diverifikasi sebelum digunakan untuk pencocokan part.

Buka `/admin/vehicles` untuk mengelola model, kategori, status, urutan, judul, tagline, sumber, grade, poster, foto utama, foto depan/belakang, dan warna (termasuk two-tone dan default). Penghapusan unit hanya menghapus model serta warna terkait; gambar tetap tersimpan. Media yang masih dipakai tidak dapat dihapus. Katalog publik statis masih menggunakan file JS lama; belum terhubung ke perubahan admin.

### Uji penerimaan Unit Kendaraan

- Impor awal di database yang sudah dimigrasikan; pastikan 17 model masuk dan 46 warna terhubung ke model yang sesuai. Catat warning foto yang hilang.
- Ulangi impor; pastikan tidak ada duplikat dan perubahan admin tidak tertimpa.
- Tambahkan unit dengan slug unik, cari dan filter berdasarkan kategori/status. Slug yang sama harus ditolak.
- Ubah foto melalui Media Library, simpan dan lihat preview. Hapus media yang dipakai kendaraan atau warna harus ditolak.
- Tambahkan dua warna dan pilih masing-masing menjadi default; pastikan hanya satu default tersimpan. Kode warna duplikat untuk model sama harus ditolak.
- Ubah status aktif/nonaktif, urutan, dan grade; pastikan data tersimpan. Hapus unit uji, pastikan warna terhapus tapi media tetap tersimpan.
- Logout dan pastikan semua route admin kendaraan tidak dapat diakses sebagai guest.
- Pastikan katalog statis pada root tidak berubah.
