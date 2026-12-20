# Deploy ke futcanza.my.id

Panduan menaikkan versi terbaru (Sprint 2–4) ke server produksi.

## Prasyarat server

- PHP 8.3 atau lebih baru, ekstensi `pdo_mysql`, `mbstring`, `openssl`, `zip`, `gd`/`imagick`.
- MySQL 8 / MariaDB 10.6+.
- Composer 2.
- Document root mengarah ke folder `public/` aplikasi.
- HTTPS aktif untuk `futcanza.my.id`.

## Jalur cepat: cPanel / shared hosting

1. **Backup dulu.** Di phpMyAdmin, pilih database lalu **Export**. Di File Manager, compress folder aplikasi dan `public_html`.
2. **Pilih PHP yang benar.** Menu **MultiPHP Manager** (atau *Select PHP Version*): PHP 8.3/8.4, aktifkan `pdo_mysql`, `mbstring`, `openssl`, `zip`, `gd`, `fileinfo`.
3. **Ambil kode.**
   - Bila ada **Git Version Control**: buat repo dengan URL `https://github.com/fajarshidiq-netizen/futcanza.git`, branch `main`, lalu klik **Pull or Deploy** → *Update from Remote*.
   - Bila tidak ada Git: unduh ZIP dari GitHub, unggah lewat File Manager, ekstrak menimpa berkas lama (kecuali `.env`, `storage/`, dan `vendor/`).
4. **Terminal cPanel** (menu **Terminal**):
   ```bash
   cd ~/path/ke/aplikasi
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   Bila Terminal tidak tersedia: jalankan `composer install --no-dev` di komputer lokal lalu unggah folder `vendor/`, dan minta hosting menjalankan `migrate` lewat Terminal pendukung.
5. **Document root.** Di **Domains**, arahkan document root `futcanza.my.id` ke folder `.../public`. Bila tidak bisa diubah, unggah isi `public/` ke `public_html` dan sesuaikan `index.php` agar menunjuk ke lokasi aplikasi.
6. **`.env`.** Edit lewat File Manager sesuai bagian 3 di bawah (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://futcanza.my.id`, database, Midtrans).
7. **Izin folder.** File Manager → klik kanan `storage` dan `bootstrap/cache` → Permissions → `775`.
8. **Cron.** Menu **Cron Jobs**, tambahkan:
   ```
   * * * * * cd /home/USER/path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
   ```
9. **Midtrans.** Atur Payment Notification URL ke `https://futcanza.my.id/webhook/midtrans`.
10. **Verifikasi** sesuai bagian 9 di bawah.

## 1. Ambil kode terbaru

Kode terbaru ada di GitHub `main`:

```bash
cd /path/ke/aplikasi
git pull origin main
```

Jika hosting tidak punya Git, unduh ZIP dari GitHub lalu unggah lewat File Manager, tetapi simpan folder `storage/` dan `.env` lama.

## 2. Dependency

```bash
composer install --no-dev --optimize-autoloader
```

Tidak perlu `npm run build`: tampilan memakai Tailwind dan Alpine dari CDN.

## 3. Konfigurasi `.env` produksi

Salin nilai dari `.env` server yang sudah ada, lalu pastikan:

```dotenv
APP_NAME=Futcanza
APP_ENV=production
APP_DEBUG=false
APP_URL=https://futcanza.my.id
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=kata_sandi

MIDTRANS_SERVER_KEY=...        # isi kredensial asli
MIDTRANS_CLIENT_KEY=...
MIDTRANS_PRODUCTION=true
MIDTRANS_SIMULASI=false
```

Jangan pernah menjalankan `php artisan key:generate` di server lama: `APP_KEY` harus tetap, kalau berubah semua sesi dan data terenkripsi jadi tidak terbaca.

## 4. Migrasi database

```bash
php artisan migrate --force
```

Migrasi baru menambahkan kolom QRIS pada `pembayaran`, opsi pembayaran pada `reservasi`, indeks laporan, serta menghapus tabel `slot_terblokir`. Sebaiknya backup database dulu:

```bash
mysqldump -u USER -p NAMA_DB > backup-sebelum-sprint4.sql
```

Jangan jalankan `migrate:fresh` atau seeder di produksi karena akan menghapus data.

## 5. Tautan penyimpanan & izin folder

```bash
php artisan storage:link
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache   # sesuaikan user web server
```

## 6. Bersihkan dan bangun cache

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ulangi `config:cache` dan `view:cache` setiap kali mengubah `.env` atau tampilan.

## 7. Scheduler (wajib)

Pembatalan reservasi kedaluwarsa berjalan lewat scheduler. Tambahkan satu cron di server:

```
* * * * * cd /path/ke/aplikasi && php artisan schedule:run >> /dev/null 2>&1
```

Di cPanel: menu **Cron Jobs**, pilih setiap menit, isi perintah di atas.

## 8. Webhook Midtrans

Di dashboard Midtrans, atur Payment Notification URL:

```
https://futcanza.my.id/webhook/midtrans
```

Pastikan `MIDTRANS_SERVER_KEY` produksi sudah benar agar signature webhook tervalidasi.

## 9. Verifikasi setelah deploy

- [ ] Halaman beranda memakai desain baru dan `https://futcanza.my.id` memuat tanpa error.
- [ ] Masuk sebagai pelanggan, pesan lapangan, dan selesaikan pembayaran QRIS.
- [ ] Masuk sebagai admin: dashboard, verifikasi pembayaran, tarif, pelanggan, pengaturan.
- [ ] Masuk sebagai pemilik: empat halaman laporan dan ekspor CSV/Excel/PDF.
- [ ] `APP_DEBUG=false`, tidak ada stack trace pada halaman error.
- [ ] Cron scheduler berjalan (cek log `storage/logs/laravel.log`).

## Rollback cepat

```bash
git checkout <commit-lama>
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
```

Database hanya bisa di-rollback dari file backup pada langkah 4 (migrasi tidak otomatis dibalik).
