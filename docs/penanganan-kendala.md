# Penanganan Kendala

Daftar masalah yang paling sering muncul beserta cara memeriksanya.

## Aplikasi tidak bisa dibuka

1. Pastikan server berjalan: `php artisan serve`.
2. Bila memakai Laragon, pastikan Apache/MySQL aktif.
3. Periksa konfigurasi database di `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
4. Jalankan `php artisan migrate` bila tabel belum lengkap.
5. Cek log terbaru di `storage/logs/laravel.log`.

## Lupa kata sandi atau akun nonaktif

- Sistem belum memiliki fitur lupa kata sandi mandiri. Hubungi admin.
- Akun dengan status nonaktif tidak bisa masuk dan akan menerima pesan agar menghubungi pengelola.
- Admin dapat mengaktifkan kembali akun lewat basis data atau panel pengelolaan akun.

## Pembayaran QRIS tidak muncul atau gagal

1. Pastikan kredensial Midtrans di `.env` sudah benar (`MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION`).
2. Tanpa kredensial, aplikasi berjalan pada mode simulasi. Halaman pembayaran menampilkan tombol simulasi pembayaran berhasil.
3. Bila QRIS kedaluwarsa, buka detail reservasi lalu buat ulang kode QRIS.
4. Notifikasi pembayaran masuk lewat `POST /webhook/midtrans`. Pastikan URL tersebut terdaftar di dashboard Midtrans dan dapat diakses dari internet (misalnya lewat tunnel saat pengembangan).

## Reservasi tertahan di Menunggu Verifikasi

- Pembayaran tunai yang dicatat admin langsung disetujui.
- Pembayaran QRIS menunggu notifikasi Midtrans. Periksa log webhook di `storage/logs/laravel.log` dan status transaksi di dashboard Midtrans.
- Reservasi lama dengan batas waktu bayar dapat dibatalkan otomatis oleh scheduler. Jalankan `php artisan schedule:work` saat pengembangan.

## Slot tidak bisa dipesan

- Slot mungkin sudah terisi reservasi lain berstatus aktif.
- Slot di luar jam operasional atau tanpa tarif berstatus tutup.
- Tanggal di masa lalu dan jam yang sudah lewat tidak dapat dipesan.
- Bila jam operasional baru diubah, muat ulang halaman jadwal.

## Ekspor Excel (.xlsx) gagal

Ekstensi PHP `zip` harus aktif. Pada php.ini, hilangkan tanda komentar pada:

```ini
extension=zip
```

Lalu mulai ulang server web. Ekspor CSV dan PDF tidak memerlukan ekstensi ini.

## Ekspor PDF gagal atau kosong

- Pastikan folder `storage/fonts` ada dan dapat ditulis. DomPDF menyimpan cache font di sana.
- Setelah membuat folder, jalankan ulang ekspor.

## Laporan okupansi terasa tidak berubah

- Laporan memakai cache lima menit dan otomatis disegarkan saat data reservasi, jam operasional, pembayaran, atau lapangan berubah.
- Pastikan filter tanggal yang dipilih memang mencakup data yang dicari.
- Reservasi berstatus menunggu atau dibatalkan tidak dihitung sebagai jam terpakai.

## Menjalankan pengujian

Pengujian memakai database terpisah `futcanza_testing` sesuai `phpunit.xml`. Pastikan database tersebut ada, lalu:

```bash
php artisan test
```

Bila semua lulus, fondasi aplikasi dalam kondisi baik.
