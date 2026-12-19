# Panduan Pelanggan

Panduan singkat untuk memesan lapangan di Futcanza.

## 1. Membuat akun dan masuk

1. Buka halaman **Daftar** di `/daftar`.
2. Isi nama, email, nomor telepon, dan kata sandi.
3. Setelah akun dibuat, Anda otomatis masuk.
4. Untuk kembali di lain waktu, masuk lewat `/masuk` dengan email dan kata sandi yang sama.

Anda tetap bisa melihat jadwal lapangan tanpa login. Login hanya wajib saat memesan.

## 2. Melihat jadwal lapangan

1. Buka menu **Lapangan** di `/lapangan`.
2. Cari berdasarkan tanggal main, nama lapangan, atau kategori jam bila perlu.
3. Buka salah satu lapangan untuk melihat jadwal per tanggal.
4. Setiap jam ditandai salah satu status berikut:
   - **Tersedia**: masih bisa dipesan.
   - **Terisi**: sudah ada reservasi lain.
   - **Tutup**: di luar jam operasional, waktu sudah lewat, atau tarif belum diatur.

## 3. Memesan lapangan

1. Pilih tanggal dan jam mulai pada halaman jadwal, lalu tentukan lama sewa.
2. Tekan tombol pemesanan. Bila belum login, Anda diarahkan untuk masuk atau daftar terlebih dahulu.
3. Periksa halaman **Ringkasan Reservasi**: lapangan, tanggal, jam, rincian tarif per jam, total biaya, dan nominal DP.
4. Pilih opsi pembayaran:
   - **DP**: bayar sebagian di muka, sisanya dilunasi di lokasi.
   - **Lunas**: bayar seluruh biaya di muka.
5. Kirim pesanan. Anda diarahkan ke halaman pembayaran QRIS.

## 4. Membayar

1. Halaman pembayaran menampilkan kode QRIS, nominal, dan kode order.
2. Pindai kode dengan aplikasi pembayaran, atau pada mode simulasi lokal tekan tombol simulasi pembayaran berhasil.
3. Setelah pembayaran diterima, reservasi otomatis berstatus **Dikonfirmasi**.
4. Bila pembayaran gagal atau kedaluwarsa, buka detail reservasi dan buat ulang kode QRIS.
5. Sisa tagihan (bila memakai DP) dibayar tunai di lokasi saat bermain.

## 5. Memantau status reservasi

Buka menu **Reservasi Saya** di `/pelanggan/reservasi`. Setiap reservasi menampilkan status:

| Status | Arti |
|---|---|
| Menunggu Pembayaran | Belum ada pembayaran yang diterima |
| Menunggu Verifikasi | Pembayaran sedang menunggu pemeriksaan |
| Dikonfirmasi | Pembayaran diterima, jadwal terkunci |
| Selesai | Sudah bermain |
| Dibatalkan | Reservasi batal |
| Tidak Hadir | Anda tidak datang pada jadwal yang dipesan |

Buka detail reservasi untuk melihat riwayat transaksi, rincian pembayaran, dan tombol aksi yang tersedia.

## 6. Mengajukan perubahan atau pembatalan

Pada detail reservasi yang masih aktif, buka formulir pengajuan lalu pilih:

- **Perubahan jadwal**: isi tanggal baru dan jam mulai baru.
- **Pembatalan**: cukup isi alasan.

Pengajuan hanya bisa dikirim sebelum batas waktu yang ditetapkan pengelola (default 24 jam sebelum jadwal main). Admin akan menyetujui atau menolaknya. Lihat [Kebijakan Pembatalan](kebijakan-pembatalan.md) untuk aturan lengkap.

## 7. Akun bermasalah?

- Akun nonaktif tidak dapat masuk. Hubungi pengelola.
- Lupa kata sandi: hubungi admin untuk pengaturan ulang.
- Kendala teknis lain: lihat [Penanganan Kendala](penanganan-kendala.md).
