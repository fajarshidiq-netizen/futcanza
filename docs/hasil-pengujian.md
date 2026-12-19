# Hasil Pengujian

Ringkasan pengujian otomatis dan keamanan dasar. Diperbarui setelah seluruh pengujian lulus.

```
php artisan test
47 tests, 572 assertions, semua lulus
```

## 1. Cakupan fungsional per fitur

| ID | Fitur | Berkas pengujian | Status |
|---|---|---|---|
| FTC-001 | Daftar, login, logout pelanggan | `AutentikasiDanPeranTest` | Lulus |
| FTC-002 | Info lapangan & cek jadwal | `JadwalDanReservasiPelangganTest` | Lulus |
| FTC-003 | Pemesanan lapangan | `JadwalDanReservasiPelangganTest`, `Sprint2PembayaranDanPengajuanTest` | Lulus |
| FTC-004 | Pembayaran DP (QRIS/tunai) | `Sprint2PembayaranDanPengajuanTest` | Lulus |
| FTC-005 | Status & riwayat reservasi | `Sprint2PembayaranDanPengajuanTest` | Lulus |
| FTC-006 | Pengajuan pembatalan/perubahan | `Sprint2PembayaranDanPengajuanTest`, `KeamananDasarTest` | Lulus |
| FTC-007 | Login/logout admin | `AutentikasiDanPeranTest` | Lulus |
| FTC-008 | Kelola lapangan & jam operasional | `AdminOperasionalTest` | Lulus |
| FTC-009 | Jadwal & ketersediaan slot | `JadwalDanReservasiPelangganTest`, `AdminOperasionalTest` | Lulus |
| FTC-010 | Kelola reservasi | `AdminOperasionalTest` | Lulus |
| FTC-011 | Verifikasi DP & pelunasan | `Sprint2PembayaranDanPengajuanTest` | Lulus |
| FTC-012 | Pembatalan otomatis | `SchedulerKedaluwarsaTest` | Lulus |
| FTC-013 | Tarif & pengaturan DP | `Sprint2PembayaranDanPengajuanTest`, `AdminOperasionalTest` | Lulus |
| FTC-014 | Data pelanggan & penanda tidak hadir | `Sprint2PembayaranDanPengajuanTest` | Lulus |
| FTC-015 | Aturan reschedule/pembatalan | `Sprint2PembayaranDanPengajuanTest` | Lulus |
| FTC-016 | Dashboard pengelola | `Sprint3LaporanDanOkupansiTest` | Lulus |
| FTC-017 | Login/logout pemilik | `AutentikasiDanPeranTest`, `Sprint3LaporanDanOkupansiTest` | Lulus |
| FTC-018 | Laporan pendapatan & jumlah reservasi | `Sprint3LaporanDanOkupansiTest` | Lulus |
| FTC-019 | Analisis okupansi & grafik | `Sprint3LaporanDanOkupansiTest` | Lulus |
| FTC-020 | Perbandingan periode & ekspor | `Sprint3LaporanDanOkupansiTest` | Lulus |

Catatan: fitur blokir slot dan unggah bukti pembayaran sudah dihapus dari sistem sesuai keputusan desain terbaru (QRIS otomatis dan pencatatan tunai oleh admin). Pengujian memastikan rute lama tidak tersedia lagi.

## 2. Pengujian keamanan dasar

Berkas: `KeamananDasarTest`.

| Pemeriksaan | Hasil |
|---|---|
| Tamu diarahkan ke halaman masuk untuk area terlindungi | Lulus |
| Akses lintas peran (pelanggan, admin, pemilik) ditolak 403 | Lulus |
| IDOR reservasi: pelanggan lain tidak bisa membuka, membayar, atau mengajukan perubahan pada reservasi orang lain | Lulus |
| Semua rute yang mengubah data memakai grup `web` yang terlindungi CSRF (kecuali webhook Midtrans yang dikecualikan di `bootstrap/app.php`) | Lulus |
| Tidak ada lagi rute unggah berkas bukti pembayaran | Lulus |

Temuan dan perbaikan: endpoint pengajuan pembatalan/perubahan sebelumnya tidak memeriksa kepemilikan reservasi. Kini `PengajuanController` memanggil `Gate::authorize('view', $reservasi)` sehingga pelanggan lain mendapat 403.

## 3. Pemeriksaan responsif

Pemeriksaan visual di perangkat belum dapat dijalankan otomatis di lingkungan ini. Yang sudah dipastikan secara struktur:

- Layout admin/pemilik memiliki sidebar yang bisa dibuka-tutup di layar kecil dengan overlay.
- Halaman pelanggan dan publik memakai grid responsif serta tabel dengan gulir horizontal.
- Halaman laporan menggunakan grid satu kolom di ponsel dan beberapa kolom di layar lebar.

Disarankan memeriksa manual di browser: halaman publik dan pelanggan pada lebar ponsel, halaman admin dan pemilik pada laptop.

## 4. Daftar periksa manual di browser

- [ ] Daftar akun baru, masuk, dan keluar.
- [ ] Cari lapangan dan buka jadwal per tanggal tanpa login.
- [ ] Pesan lapangan dengan opsi DP dan lunas, lalu selesaikan pembayaran QRIS mode simulasi.
- [ ] Buka reservasi, ajukan pembatalan, lalu proses dari akun admin.
- [ ] Catat pembayaran tunai dari akun admin.
- [ ] Buka dashboard admin dan pastikan angka sesuai data terbaru.
- [ ] Masuk sebagai pemilik, buka empat halaman laporan, ubah filter tanggal, dan unduh CSV, Excel, serta PDF.
- [ ] Coba buka halaman admin dari akun pemilik dan pastikan ditolak.
- [ ] Periksa tampilan di ponsel untuk halaman pelanggan dan publik.
