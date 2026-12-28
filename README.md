# TCO Kalla Toyota

Website katalog informasi aksesori dan GR Merchandise, tanpa transaksi atau checkout. Laravel 12 + MySQL merupakan satu sumber data untuk situs publik dan admin.

## Struktur
- `backend/`: aplikasi Laravel, konfigurasi, routing, admin, view publik.
- `backend/public/`: satu-satunya document root; CSS, JS dan branding publik.
- `backend/resources/views/frontend/`: halaman katalog, detail unit, detail merchandise, navbar CMS bersama.
- `backend/database/data/`: snapshot awal katalog JSON.
- `backend/database/assets/`: aset sumber importer, tidak tersedia langsung melalui web.
- `backend/database/reference/`: referensi historis harga dan [audit aset](backend/database/reference/AUDIT.md).
- `backend/storage/app/private/media/`: Media Library lokal (tidak masuk Git).

## Laragon (instalasi yang sudah ada)

Backup database `tco_toyota` dan folder media sebelum pembaruan. Periksa perubahan lokal dengan `git status`, jangan reset atau clean paksa.

```powershell
cd C:\laragon\www\tco-toyota
git pull origin main
cd backend
php artisan config:clear
php artisan migrate
php artisan optimize:clear
```

Pastikan `backend/.env` menggunakan `DB_DATABASE=tco_toyota` (bukan Fleet HK). Pertahankan APP_KEY, sesi dan credential yang sudah digunakan. Atur virtual host Apache Laragon agar DocumentRoot menunjuk `C:/laragon/www/tco-toyota/backend/public`, AllowOverride All, dan mod_rewrite aktif. Sesuaikan APP_URL dengan hostname yang digunakan. Reload Apache jika konfigurasi virtual host berubah.

Publik: `/`, `/index.html`, `/detail.html?unit=agya`, `/merchandise-detail.html?category=...`. Admin: `/admin`. Menu aktif CMS tampil pada semua halaman; halaman draft tidak ditampilkan. Katalog membaca SQL setiap permintaan, tanpa file data JS lama.

Instalasi baru dan prosedur uji: [backend/README.md](backend/README.md). Jangan mengulang import pada database yang sudah berisi data admin kecuali memang ingin menambahkan entri snapshot yang belum ada.
