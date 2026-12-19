# Panduan Pemilik

Panduan untuk pemilik usaha yang memakai panel laporan di `/pemilik`.

## 1. Masuk dan keluar

1. Buka `/masuk`.
2. Masuk dengan akun berperan pemilik.
3. Anda langsung diarahkan ke **Laporan Pendapatan**.
4. Tombol **Keluar** ada di bagian bawah sidebar.

Panel pemilik bersifat **hanya-baca**. Semua upaya mengubah data dari area pemilik ditolak sistem. Perubahan data operasional dilakukan admin.

## 2. Laporan pendapatan

Buka `/pemilik/laporan/pendapatan`.

- Total pendapatan, jumlah transaksi disetujui, rata-rata per transaksi, pendapatan hari ini, dan bulan ini.
- Pendapatan per metode pembayaran: QRIS, tunai, dan transfer.
- Grafik pendapatan harian dan bulanan.
- Tabel rincian harian dan bulanan.

Pendapatan dihitung dari pembayaran berstatus **disetujui**, memakai waktu verifikasi (atau waktu bayar bila waktu verifikasi belum tercatat).

## 3. Laporan reservasi

Buka `/pemilik/laporan/reservasi`.

- Total reservasi pada periode terpilih, termasuk semua status.
- Jumlah reservasi yang dikonfirmasi atau selesai, yang menunggu pembayaran atau verifikasi, dibatalkan, dan tidak hadir.
- Jumlah per status, per lapangan, per hari, dan per bulan.
- Grafik reservasi harian dan bulanan.

## 4. Okupansi dan jam ramai

Buka `/pemilik/okupansi`.

- Tingkat okupansi periode, yaitu jam terpakai dibagi jam tersedia.
- Jam paling ramai dan paling sepi berdasarkan jumlah sesi.
- Grafik trafik per jam dan okupansi per lapangan.
- Tren okupansi harian dan rincian per tanggal.

Rumus okupansi:

```
okupansi = jam terpakai / jam tersedia x 100%
```

- Jam terpakai: durasi reservasi berstatus `dikonfirmasi` atau `selesai`.
- Jam tersedia: total jam operasional seluruh lapangan pada setiap hari dalam periode.

## 5. Perbandingan periode

Buka `/pemilik/perbandingan`.

1. Isi periode A (pembanding) dan periode B (periode yang dinilai).
2. Tekan **Bandingkan periode**.
3. Halaman menampilkan perubahan pendapatan, transaksi, reservasi terpakai, jam terpakai, dan okupansi, lengkap dengan perbandingan per lapangan.

Secara bawaan, periode A adalah bulan lalu penuh dan periode B adalah bulan berjalan sampai hari ini.

## 6. Filter tanggal

Setiap halaman laporan memiliki kolom tanggal mulai dan selesai.

- Secara bawaan menampilkan awal bulan ini sampai hari ini.
- Tekan **Terapkan periode** setelah mengubah tanggal.
- Tekan **Atur ulang** untuk kembali ke periode bawaan.

## 7. Ekspor laporan

Pada setiap halaman laporan tersedia tombol:

- **Unduh CSV**: untuk pengolahan cepat di spreadsheet.
- **Unduh Excel**: berkas `.xlsx` dengan kolom rapi.
- **Unduh PDF**: dokumen siap cetak untuk arsip atau rapat.

Ekspor mengikuti periode dan filter yang sedang ditampilkan. Untuk perbandingan, keempat tanggal periode ikut diekspor.

## 8. Catatan pembacaan laporan

- Okupansi perbandingan antarperiode bisa turun meskipun pendapatan naik. Ini normal karena okupansi mengukur pemakaian jam, bukan nilai rupiah.
- Angka "jam tersedia" bergantung pada jam operasional yang diatur admin.
- Laporan dihitung ulang otomatis saat data berubah, dengan cache singkat lima menit untuk mempercepat halaman.
