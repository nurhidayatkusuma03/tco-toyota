# TCO Toyota — Laravel foundation

Tahap awal, terpisah dari katalog statis di root agar deployment existing tidak terganggu. PHP 8.2+, Composer, MySQL. Buat database tco_toyota, lalu dari folder backend jalankan `composer install`, salin `.env.example` ke `.env`, sesuaikan kredensial, `php artisan key:generate`, `php artisan migrate`. Endpoint `/up` untuk health check. Admin panel, autentikasi, CMS menu/halaman dan Media Library tersedia. Migrasi katalog dan integrasi katalog statis belum selesai. Jangan deploy backend sebagai aplikasi produksi pada tahap ini. Document root backend harus menunjuk ke public/.


## Media Library

Setelah menarik commit terbaru, jalankan dari `backend/`:

```sh
php artisan migrate
php artisan optimize:clear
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


## TCO & Aksesori

Dari folder `backend/` jalankan:

```sh
php artisan migrate
php artisan tco:import-vehicles
php artisan tco:import-accessories
php artisan optimize:clear
```

Impor memakai snapshot katalog saat modul ini dibuat: 141 kartu aksesori pada 15 dari 17 model (bZ4X dan Vellfire belum memiliki part pada data sumber), 56 SKU varian warna, 10 komponen, dan 24 pilihan. Harga dalam rupiah, dengan label RTCO After Tax sesuai sumber proyek; belum merupakan verifikasi ulang dokumen resmi. Tidak ada penjumlahan otomatis harga komponen, varian, atau pilihan. Harga dan grade yang tidak tersedia tetap kosong. Aset gambar lokal yang tidak ada/tidak memenuhi batas Media Library dilewati dengan warning. Part yang unit atau warnanya belum terpetakan dilewati dengan warning dan exit code 1. Impor ulang tidak menimpa part yang sudah ada (kunci unit + kode kartu).

Buka `/admin/accessories` untuk menambah/edit/hapus aksesori, filter model dan jenis, mencari SKU utama maupun rincian, kelola status dan foto. Varian warna harus memakai warna milik unit terkait. Penghapusan unit, warna, atau media yang masih digunakan aksesori ditolak. Aksesori yang dihapus hanya menghapus rincian serta relasi fotonya, bukan file media. Katalog publik statis belum memakai database.

### Uji penerimaan TCO & Aksesori

- Setelah impor kendaraan, impor aksesori; cocokkan 141 kartu dan jumlah rincian dengan data sumber. Catat warning aset yang hilang.
- Jalankan impor lagi, pastikan tidak muncul duplikat dan data admin tetap.
- Cari SKU varian Agya; pastikan kartu induk muncul. Filter unit, kategori dan status.
- Edit harga, grade, dan foto utama; pastikan form menampilkan hasil simpan. Coba harga negatif dan kode kartu duplikat pada unit yang sama; pastikan ditolak.
- Buat varian untuk warna pada unit yang sama; coba warna milik unit lain via POST dan pastikan ditolak. Tambahkan komponen dan pilihan tanpa warna.
- Periksa kartu Premium Horn Agya: total 3 komponen bukan harga paket resmi; harga masing-masing komponen disimpan terpisah.
- Hapus foto yang masih terpakai dan warna/unit yang masih terhubung aksesori; pastikan ditolak. Hapus aksesori uji dan pastikan media tetap tersedia.
- Pastikan guest tidak dapat membuka atau menjalankan aksi pengelolaan aksesori; katalog statis tetap tidak berubah.


## GR Merchandise

Pastikan koneksi database backend mengarah ke database TCO (`tco_toyota`), bukan database Fleet HK atau KPI BP. Dari direktori `backend/` jalankan:

```sh
php artisan migrate
php artisan tco:import-merchandise
php artisan optimize:clear
```

Impor snapshot GR Apparel & Merchandise Catalog yang sudah digunakan frontend: 9 grup (Apparel dan Gears), 38 produk, 114 Part Number. Warna, spesifikasi, harga katalog, foto grup/model dan foto produk dipertahankan. Empat produk tidak memiliki foto dan empat tidak memiliki Part Number pada sumber; informasi yang tidak tersedia tetap kosong. Harga spesifik varian belum tersedia pada sumber dan tidak dihitung otomatis. Foto disalin melalui Media Library jika file lokal tersedia dan memenuhi batas validasi; jika tidak, importer memberi warning. Impor ulang melewati produk berdasarkan identitas sumber yang tetap meskipun nama atau grup produk diedit.

Buka `/admin/merchandise` untuk daftar produk, filter, pencarian nama/Part Number, edit grup, harga, warna, material, foto dan SKU ukuran/warna/tunggal. Grup dengan produk dan media yang masih terpakai tidak dapat dihapus. Produk yang dihapus tidak menghapus media asli. Status efektif produk aktif jika produk dan grup sama-sama aktif. Katalog statis customer belum terhubung ke database.

### Uji penerimaan Merchandise

- Impor awal dan cocokkan jumlah 9 grup, 38 produk, 114 SKU; ulangi untuk memeriksa tidak ada duplikasi atau harga admin tertimpa.
- Cari SKU ukuran pakaian dan SKU warna tumbler; pastikan produk induk ditemukan.
- Edit harga, foto, grup, material, status, dan warna; pastikan perubahan tersimpan. Coba harga negatif dan SKU warna yang tidak tersedia; pastikan ditolak.
- Tambah SKU ukuran/warna, hapus SKU uji; label per jenis harus unik pada produk.
- Nonaktifkan grup dan pastikan status efektif produk nonaktif. Penghapusan grup berisi produk dan media terpakai harus ditolak.
- Pastikan guest tidak dapat mengakses route admin dan frontend statis tetap utuh.

Untuk setup lokal baru, `.env.example` memuat cookie session unik TCO dan durasi 480 menit. File `.env` lokal yang sudah ada tidak otomatis berubah oleh git pull.
