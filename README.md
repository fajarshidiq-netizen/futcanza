# Futcanza

**Futcanza** adalah aplikasi berbasis web untuk membantu proses reservasi dan pengelolaan operasional lapangan futsal. Aplikasi ini dirancang untuk mempermudah pelanggan dalam melihat jadwal lapangan dan melakukan reservasi secara online, sekaligus membantu pengelola mengatur aktivitas operasional.

## Fitur Utama

- **Reservasi Lapangan:** Pelanggan dapat melihat jadwal dan melakukan pemesanan lapangan.
- **Manajemen Jadwal:** Pengelola dapat mengatur jam operasional, tarif, dan ketersediaan lapangan.
- **Pembayaran:** Mendukung pencatatan pembayaran dan verifikasi bukti transfer.
- **Manajemen Pelanggan:** Pengelolaan data pelanggan dan riwayat reservasi.
- **Dashboard Admin:** Membantu pengelola memantau aktivitas reservasi.
- **Laporan Pendapatan:** Menyediakan informasi transaksi dan pendapatan.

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

Sesuaikan konfigurasi database pada file `.env`, kemudian jalankan migrasi:

```bash
php artisan migrate
```

Jalankan aplikasi:

```bash
php artisan serve
```

Pada terminal lainnya, jalankan:

```bash
npm run dev
```

## Status Pengembangan

Futcanza dikembangkan secara bertahap dengan fokus pada sistem reservasi, pengelolaan jadwal, pembayaran, dan administrasi lapangan futsal.