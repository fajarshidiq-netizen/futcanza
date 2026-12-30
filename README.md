# Futcanza

**Futcanza** adalah aplikasi berbasis web untuk membantu proses reservasi dan pengelolaan operasional lapangan futsal. Aplikasi ini dirancang untuk mempermudah pelanggan dalam melihat jadwal lapangan dan melakukan reservasi secara online, sekaligus membantu pengelola mengatur aktivitas operasional.

## Fitur Utama

- **Reservasi Lapangan:** Pelanggan dapat melihat jadwal dan melakukan pemesanan lapangan.
- **Pembayaran QRIS & Tunai:** Pembayaran QRIS Midtrans (mode simulasi lokal saat pengembangan) yang terkonfirmasi otomatis lewat webhook, serta pencatatan DP dan pelunasan tunai oleh admin.
- **Pengajuan Perubahan:** Pelanggan dapat mengajukan pembatalan atau perubahan jadwal, lalu admin menyetujui atau menolaknya.
- **Manajemen Jadwal:** Pengelola dapat mengatur lapangan, jam operasional, tarif per jam, dan status aktif lapangan.
- **Manajemen Pelanggan:** Pengelolaan data pelanggan, riwayat reservasi, dan penanda sering tidak hadir.
- **Dashboard Admin:** Ringkasan jumlah reservasi per status, reservasi hari ini, pembayaran dan pengajuan yang menunggu, jadwal hari ini, serta riwayat transaksi terbaru.
- **Laporan Pemilik (baca-saja):** Laporan pendapatan harian dan bulanan, jumlah reservasi per periode, analisis okupansi per lapangan, grafik jam paling ramai dan paling sepi, perbandingan antarperiode, serta ekspor laporan CSV, Excel, dan PDF.

## Teknologi

- Laravel
- PHP
- MySQL
- JavaScript
- CSS
- Vite

## Instalasi

Clone repository:

```bash
git clone https://github.com/fajarshidiq-netizen/futcanza.git
```

Masuk ke direktori project:

```bash
cd futcanza
```

Install dependency PHP:

```bash
composer install
```

Salin file environment:

```bash
cp .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

Install dependency frontend:

```bash
npm install
```

Sesuaikan konfigurasi database pada file `.env`, kemudian jalankan migrasi beserta data awal:

```bash
php artisan migrate:fresh --seed
```

Buat tautan penyimpanan publik agar foto lapangan dan bukti transfer dapat ditampilkan:

```bash
php artisan storage:link
```

Catatan paket ekspor laporan:
- Ekstensi PHP `zip` harus aktif agar ekspor Excel (`.xlsx`) dapat dibuat. Jika belum aktif, buka `php.ini` lalu hilangkan tanda komentar pada `extension=zip`.
- Folder `storage/fonts` harus ada dan dapat ditulis karena dipakai DomPDF untuk cache font saat membuat ekspor PDF.

Jalankan aplikasi:

```bash
php artisan serve
```

Pada terminal lainnya, jalankan:

```bash
npm run dev
```

Untuk menjalankan scheduler pembatalan reservasi kedaluwarsa saat pengembangan:

```bash
php artisan schedule:work
```

## Akun Demo

Semua akun memakai kata sandi `password`.

| Peran | Email |
|---|---|
| Admin | admin@futcanza.test |
| Pemilik | pemilik@futcanza.test |
| Pelanggan | budi@futcanza.test |
| Pelanggan | siti@futcanza.test |

## Data Demo

`DatabaseSeeder` hanya mengisi data dasar (akun, lapangan, jam operasional, tarif, pengaturan) agar pengujian tetap bersih. Untuk mengisi dashboard dan laporan dengan riwayat reservasi dan pembayaran contoh selama 90 hari terakhir:

```bash
php artisan db:seed --class=DemoSeeder
```

Reservasi demo memakai awalan kode `DEMO-`. Seeder ini aman dijalankan berulang: bila data demo sudah ada, seeder berhenti tanpa membuat duplikat. `DemoSeeder` dinonaktifkan di luar lingkungan `local`/`testing` agar data reservasi produksi hanya berasal dari pelanggan atau input manual admin.

Untuk membersihkan reservasi demo yang terlanjur ada di database:

```bash
php artisan reservasi:bersihkan-demo
```

Tambahkan `--force` untuk melewati konfirmasi.

## Dokumentasi

- [Panduan Pelanggan](docs/panduan-pelanggan.md)
- [Panduan Admin](docs/panduan-admin.md)
- [Panduan Pemilik](docs/panduan-pemilik.md)
- [Kebijakan Pembatalan dan Perubahan Jadwal](docs/kebijakan-pembatalan.md)
- [Penanganan Kendala](docs/penanganan-kendala.md)
- [Hasil Pengujian](docs/hasil-pengujian.md)

## Tautan Desain

- **Figma**: tautan berkas desain diisi oleh tim setelah disepakati. Belum tersedia di repositori ini.
- **ERD**: rancangan basis data lengkap ada di `FUTCANZA_SPEC.md` bagian 5 (Rancangan Basis Data), termasuk catatan relasi.

## Status Pengembangan

Sprint 0 (fondasi & skema database), Sprint 1 (reservasi & pengelolaan jadwal), Sprint 2 (pembayaran QRIS/tunai, verifikasi, tarif, pelanggan, serta pengajuan pembatalan/perubahan jadwal), dan Sprint 3 (dashboard admin, laporan pendapatan & reservasi, analisis okupansi & jam ramai/sepi, perbandingan periode, ekspor CSV/Excel/PDF, dan panel pemilik baca-saja) telah diimplementasikan.

Ringkasan halaman pemilik:

- `/pemilik/laporan/pendapatan`: pendapatan harian dan bulanan dari pembayaran berstatus disetujui.
- `/pemilik/laporan/reservasi`: jumlah reservasi per hari, bulan, status, dan lapangan.
- `/pemilik/okupansi`: jam terpakai dibanding jam operasional tiap lapangan, tren harian, serta grafik jam paling ramai dan paling sepi.
- `/pemilik/perbandingan`: perbandingan pendapatan, reservasi, jam terpakai, dan okupansi antarperiode.
- `/pemilik/ekspor/{csv|xlsx|pdf}`: unduh laporan sesuai jenis dan filter periode.

Panel pemilik bersifat hanya-baca. Semua permintaan POST, PUT, PATCH, dan DELETE ke `/pemilik/*` ditolak dengan kode 403.

Sprint penutup juga sudah dikerjakan: pengujian fungsional dan keamanan dasar, perbaikan IDOR pada pengajuan pelanggan, konfirmasi aksi berbahaya, pesan validasi bahasa Indonesia, dokumentasi pengguna, serta seeder demo.

Jalankan pengujian fitur dengan:

```bash
php artisan test
```