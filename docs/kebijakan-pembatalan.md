# Kebijakan Pembatalan dan Perubahan Jadwal

Halaman ini menjelaskan aturan yang diterapkan sistem Futcanza.

## Siapa yang dapat mengajukan

- Pelanggan pemilik reservasi, lewat halaman detail reservasi.
- Hanya untuk reservasi yang masih aktif: `menunggu_pembayaran`, `menunggu_verifikasi`, atau `dikonfirmasi`.

## Batas waktu

- Pengajuan harus dikirim minimal **N jam** sebelum jadwal main.
- Nilai N diatur admin di menu Pengaturan Sistem (default 24 jam).
- Setelah melewati batas, formulir pengajuan ditolak dengan pesan yang menjelaskan batas tersebut.

## Satu pengajuan per reservasi

- Hanya boleh ada satu pengajuan berstatus menunggu untuk setiap reservasi.
- Setelah admin memproses, pelanggan dapat mengajukan lagi bila reservasi masih aktif.

## Jenis pengajuan

### Pembatalan

- Pelanggan mengisi alasan.
- Bila disetujui admin, status reservasi menjadi `dibatalkan`.
- Bila ditolak, status reservasi tidak berubah.

### Perubahan jadwal

- Pelanggan memilih tanggal baru dan jam mulai baru.
- Lama sewa mengikuti reservasi lama.
- Saat diajukan dan saat disetujui, sistem mengecek bentrok jadwal pada lapangan yang sama.
- Bila slot baru sudah terisi, pengajuan tidak bisa disetujui dan tetap menunggu keputusan admin.
- Bila disetujui, jadwal, rincian jam, dan tarif reservasi diperbarui. Pembayaran QRIS yang masih menunggu otomatis ditolak karena nominal bisa berubah, dan pelanggan perlu membuat QRIS baru.

## Pengembalian dana

- Sistem **tidak** memproses pengembalian dana secara otomatis.
- Pembayaran yang sudah masuk (DP atau lunas) diselesaikan di luar sistem oleh pengelola, misalnya lewat transfer balik atau kebijakan potongan yang berlaku.
- Karena itu, persetujuan pembatalan sebaiknya mempertimbangkan status pembayaran yang sudah tercatat.

## Tindakan admin

- Semua pengajuan diproses manusia: admin menyetujui atau menolak.
- Penolakan wajib menyertakan alasan yang dibaca pelanggan.
- Keputusan tercatat pada data pengajuan dan riwayat transaksi reservasi.
