# Panduan Admin

Panduan untuk pengelola operasional Telaga Futsal yang memakai panel admin di `/admin`.

## 1. Masuk ke panel

1. Buka `/masuk`.
2. Masuk dengan akun berperan admin.
3. Anda diarahkan ke **Dashboard Operasional**.

## 2. Dashboard

Dashboard menampilkan:

- Jadwal main hari ini beserta status setiap reservasi.
- Jumlah reservasi per status (menunggu pembayaran, menunggu verifikasi, dikonfirmasi, selesai, dibatalkan, tidak hadir).
- Jumlah pembayaran QRIS yang masih menunggu dan pengajuan yang menunggu keputusan.
- Riwayat transaksi terbaru.

Kartu status dapat diklik untuk langsung membuka daftar reservasi dengan filter status tersebut.

## 3. Kelola reservasi

Menu **Kelola Reservasi** di `/admin/reservasi`.

- **Cari dan filter** reservasi berdasarkan kode, pelanggan, tanggal, atau status.
- **Catat reservasi manual** lewat tombol `Catat reservasi manual` untuk pelanggan walk-in atau lewat telepon. Pelanggan tanpa akun juga bisa dicatat.
- **Buka detail** reservasi untuk:
  - Mengubah status lewat tombol centang: tandai selesai, tandai tidak hadir, atau batalkan.
  - Mengubah jadwal (reschedule) dengan alasan. Sistem mengecek bentrok jadwal otomatis.
  - Mencatat pembayaran tunai: DP, pelunasan, atau lunas.
- Tindakan berbahaya meminta konfirmasi terlebih dahulu.

Menandai tidak hadir menambah jumlah ketidakhadiran pelanggan. Bila melewati ambang yang diatur, pelanggan otomatis ditandai sering tidak hadir.

## 4. Pengajuan dari pelanggan

Menu **Pengajuan Perubahan** di `/admin/pengajuan`.

1. Setiap baris menampilkan jenis pengajuan (pembatalan atau perubahan jadwal), alasan pelanggan, dan jadwal yang diminta.
2. Pilih **Setujui** atau **Tolak**.
3. Penolakan wajib menyertakan alasan.
4. Persetujuan perubahan jadwal mengecek ulang bentrok pada jadwal baru. Bila slot sudah terisi, pengajuan tetap menunggu dan muncul pesan galat.

## 5. Data pelanggan

Menu **Data Pelanggan** di `/admin/pelanggan`.

- Lihat daftar pelanggan, jumlah ketidakhadiran, dan penanda sering tidak hadir.
- Buka detail untuk melihat riwayat sewa pelanggan.
- Ubah nama, nomor telepon, dan catatan.
- Terapkan ambang tidak hadir untuk menandai pelanggan secara manual.

## 6. Lapangan, jam operasional, dan tarif

Menu **Lapangan & Tarif**.

- **Tambah lapangan** lewat `/admin/lapangan/tambah`. Lapangan tidak dihapus, hanya dinonaktifkan agar riwayat tetap aman.
- **Aktifkan atau nonaktifkan** lapangan dari daftar. Lapangan nonaktif tidak bisa dipesan.
- **Jam operasional** diatur per lapangan dan per hari. Jadwal publik hanya menampilkan slot di dalam jam ini.
- **Tarif** diatur per lapangan dengan rentang jam dan kategori biasa atau sibuk. Rentang jam tarif tidak boleh tumpang tindih. Perubahan tarif tidak mengubah reservasi lama karena tarif sudah tersimpan pada rincian reservasi.

## 7. Pengaturan sistem

Menu **Pengaturan Sistem** di `/admin/pengaturan`.

| Pengaturan | Fungsi |
|---|---|
| Persentase DP | Bagian dari total biaya yang harus dibayar di muka |
| Batas ajukan perubahan jam | Minimal jam sebelum jadwal main untuk mengajukan pembatalan atau perubahan |
| Ambang sering tidak hadir | Jumlah ketidakhadiran yang memicu penanda pelanggan |

## 8. Pembayaran QRIS

Pembayaran QRIS dikonfirmasi otomatis lewat notifikasi Midtrans. Pada mode simulasi lokal (tanpa kredensial Midtrans), pelanggan menyelesaikan pembayaran dari halaman QRIS dengan tombol simulasi. Pencairan dan rekonsiliasi tetap dilakukan pengelola di sisi Midtrans atau rekening usaha.
