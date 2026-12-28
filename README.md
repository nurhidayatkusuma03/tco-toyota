# TCO Kalla Toyota

Website katalog informasi aksesori dan GR Merchandise, tanpa transaksi atau checkout. Laravel 12 + MySQL merupakan satu sumber data untuk situs publik dan admin.

## Struktur

Root repository adalah root aplikasi Laravel. Tidak ada aplikasi terpisah dalam folder backend.
- `app/`, `config/`, `routes/`: aplikasi, konfigurasi dan routing.
- `public/`: satu-satunya document root; CSS, JS dan branding publik.
- `resources/views/frontend/`: halaman katalog, detail unit, detail merchandise, navbar CMS.
- `database/data/`: snapshot awal katalog JSON.
- `database/assets/`: aset sumber importer, tidak tersedia langsung melalui web.
- `database/reference/`: referensi historis harga dan [audit aset](database/reference/AUDIT.md).
- `storage/app/private/media/`: Media Library lokal (tidak masuk Git).
- `tests/`: pengujian katalog dan integrasi.
- `scripts/migrate-laragon-layout.ps1`: bantuan pemindahan data lokal dari layout lama.

## Laragon (instalasi yang masih memakai folder backend)

1. Backup database `tco_toyota` menggunakan HeidiSQL, serta salin `backend/.env` dan `backend/storage/app` ke lokasi aman di luar repository. Pertahankan APP_KEY. Jangan hapus konfigurasi/media lama.
2. Periksa `git status`. Selesaikan perubahan file yang dilacak dengan aman sebelum pull; jangan reset atau clean paksa.
3. Dari PowerShell di root repository:

```powershell
cd C:\laragon\www\tco-toyota
git pull origin main
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\migrate-laragon-layout.ps1
composer install
php artisan config:clear
php artisan migrate
php artisan optimize:clear
```

Script menyalin .env, composer.lock (jika ada), storage/app dan file sesi dari layout lama tanpa menimpa file berbeda. Ia tidak menghapus file atau mengubah data MySQL. Jika melaporkan konflik, hentikan proses dan periksa sumber/destinasi. Bila data lama sudah dibackup di tempat lain, berikan `-LegacyRoot` dengan path folder yang berisi .env dan storage. Composer membuat vendor yang sesuai dengan lokasi baru. Jangan membuat ulang APP_KEY atau mengimpor ulang katalog pada database yang sudah berisi data.

4. Atur virtual host Apache Laragon agar DocumentRoot menunjuk `C:/laragon/www/tco-toyota/public`, termasuk blok Directory dengan AllowOverride All, dan mod_rewrite aktif. Sesuaikan APP_URL dengan hostname yang digunakan. Reload Apache jika konfigurasi virtual host berubah.
5. Buka website, admin dan foto lama; pastikan semua berfungsi. Setelah terverifikasi, pindahkan sisa folder backend lokal ke lokasi backup di luar repository (jangan langsung menghapusnya).

## Pembaruan berikutnya (sudah memakai root Laravel)
```powershell
cd C:\laragon\www\tco-toyota
git pull origin main
php artisan config:clear
php artisan migrate
php artisan optimize:clear
```

Publik: `/`, `/index.html`, `/detail.html?unit=agya`, `/merchandise-detail.html?category=...`. Admin: `/admin`. Menu aktif CMS tampil pada semua halaman; halaman draft tidak ditampilkan. Katalog membaca SQL setiap permintaan.

Instalasi baru dan prosedur uji: [INSTALL.md](INSTALL.md). Jangan ulangi import pada database yang sudah berisi data admin kecuali memang ingin menambahkan entri snapshot yang belum ada.
