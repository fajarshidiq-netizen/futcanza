# FUTCANZA — Spesifikasi Pengembangan (Laravel)

> Sistem Informasi Reservasi, Pembayaran DP, dan Analisis Okupansi Lapangan Futsal Berbasis Web
> Studi kasus: **Telaga Futsal** — Universitas Amikom Yogyakarta, Prodi Sistem Informasi
> Tim: Fajar Shidiq Aziq (24.12.3284), Arman Rizki Ramadan (24.12.3297), Ikhwan Abdillah (24.12.3311)
> Dosen pengampu: Ika Nur Fajri, S.Kom, M.Kom
> Sumber: laporan UTS TPDB + SRS Futcanza. Prefix ID fitur: `FTC-xxx`.

Dokumen ini dipakai sebagai acuan tunggal pengembangan (dan sebagai konteks bila memakai AI coding assistant). Seluruh teks antarmuka berbahasa Indonesia.

---

## 1. Ringkasan Produk

Futcanza adalah aplikasi web untuk reservasi lapangan futsal. Pelanggan melihat jadwal, memesan jam, membayar DP lewat transfer bank manual, lalu mengunggah bukti. Admin memverifikasi pembayaran secara manual, mengelola lapangan/tarif/blokir slot, dan memproses pembatalan atau perubahan jadwal. Pemilik melihat laporan pendapatan dan analisis okupansi (hanya-baca).

**Batasan penting**
- Tanpa payment gateway. Semua pembayaran diverifikasi manual oleh admin.
- Hanya melayani satu usaha (Telaga Futsal), bukan multi-tenant, tanpa langganan.
- Pelanggan bisa melihat jadwal tanpa login, tetapi wajib login untuk memesan.
- Admin dapat mencatat reservasi telepon/datang langsung (pelanggan boleh tanpa akun).
- Tidak ada integrasi sistem eksternal. Perlu koneksi internet.

## 2. Tech Stack

| Lapisan | Pilihan |
|---|---|
| Bahasa/Framework | PHP + Laravel (versi stabil sesuai PHP lokal), pola MVC |
| Template | Blade |
| Auth & role | Laravel Breeze + middleware role (`pelanggan`, `admin`, `pemilik`) |
| Database | MySQL (via XAMPP/Laragon + phpMyAdmin), Eloquent ORM + Migration + Seeder |
| UI | Tailwind CSS (atau Bootstrap, diputuskan tim) + JavaScript secukupnya (pilih slot, filter) |
| Grafik | Chart.js |
| Ekspor | `maatwebsite/excel` (CSV/Excel), `barryvdh/laravel-dompdf` (PDF) |
| Scheduler | Laravel Scheduler (`schedule:run` via cron) |
| Penyimpanan berkas | Laravel Storage (`public` disk) untuk foto lapangan & bukti bayar |
| Tools | Composer, Laragon/XAMPP, Git/GitHub, VS Code, Figma |

## 3. Aktor & Hak Akses

| Aktor | Akses |
|---|---|
| Tamu (belum login) | Lihat info lapangan & jadwal, daftar, login |
| Pelanggan | F01–F08 (FTC-001 s.d. 006): reservasi miliknya sendiri |
| Admin | FTC-007 s.d. 016: seluruh data operasional + dashboard |
| Pemilik | FTC-017 s.d. 020: laporan & okupansi, **hanya-baca** |
| Sistem (scheduler) | Pembatalan otomatis reservasi lewat batas bayar (FTC-012) |

Route dikelompokkan dengan prefix dan middleware: `/` (publik), `/pelanggan/*`, `/admin/*`, `/pemilik/*`.

## 4. Konvensi

- Nama tabel & kolom: `snake_case` bahasa Indonesia, **sesuai laporan** (jangan diterjemahkan). Karena nama tabel Indonesia, set `protected $table` dan `protected $primaryKey` di setiap Model.
- PK `BIGINT UNSIGNED AUTO_INCREMENT` bernama `id_<tabel>`.
- Mata uang Rupiah `Rp`, tanggal `dd-mm-yyyy`, jam 24 jam. Timezone `Asia/Jakarta`.
- Validasi memakai Form Request di sisi server. Aksi berbahaya (batal/hapus) wajib konfirmasi.
- Tombol yang memicu proses server menampilkan indikator loading dan dinonaktifkan setelah klik (cegah double submit).
- Status selalu ditampilkan **warna + label teks**.
- Seluruh perubahan status reservasi dicatat ke `riwayat_transaksi`.
- Operasi yang menyentuh reservasi/pembayaran memakai `DB::transaction()`.

**Warna status**

| Status | Warna |
|---|---|
| Slot tersedia | Hijau |
| Slot terisi | Merah |
| Slot tutup/diblokir | Abu gelap |
| Slot dipilih | Biru |
| Menunggu pembayaran | Kuning |
| Menunggu verifikasi | Oranye |
| Dikonfirmasi | Hijau |
| Selesai | Abu-abu |
| Dibatalkan / Tidak hadir | Merah |

## 5. Rancangan Basis Data

Semua FK dan perilaku `ON DELETE / ON UPDATE` mengikuti laporan. `ON UPDATE CASCADE` berlaku di semua FK.

### 5.1 `pengguna`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_pengguna | BIGINT UNSIGNED PK | AI |
| nama | VARCHAR(100) | NOT NULL |
| email | VARCHAR(150) | NOT NULL, UNIQUE |
| kata_sandi_hash | VARCHAR(255) | NOT NULL, hash saja |
| peran | ENUM('pelanggan','admin','pemilik') | NOT NULL, default `pelanggan` |
| status_akun | ENUM('aktif','nonaktif') | NOT NULL, default `aktif` |
| dibuat_pada | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |

> Catatan Laravel: Breeze default memakai kolom `password`. Override `getAuthPassword()` di model `Pengguna` agar mengembalikan `kata_sandi_hash`, dan set `$primaryKey = 'id_pengguna'`. Matikan `timestamps` atau petakan `CREATED_AT = 'dibuat_pada'`.

### 5.2 `pelanggan`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_pelanggan | BIGINT UNSIGNED PK | AI |
| id_pengguna | BIGINT UNSIGNED FK NULL | UNIQUE → pengguna; ON DELETE SET NULL |
| nama_pelanggan | VARCHAR(100) | NOT NULL |
| nomor_telepon | VARCHAR(20) | NOT NULL |
| jumlah_tidak_hadir | SMALLINT UNSIGNED | NOT NULL, default 0 |
| sering_tidak_hadir | TINYINT(1) | NOT NULL, default 0 (0/1) |
| catatan | TEXT | NULL |

### 5.3 `lapangan`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_lapangan | BIGINT UNSIGNED PK | AI |
| nama_lapangan | VARCHAR(100) | NOT NULL, UNIQUE |
| deskripsi | TEXT | NULL |
| foto | VARCHAR(255) | NULL (path berkas) |
| status | ENUM('aktif','nonaktif') | NOT NULL, default `aktif` |

Lapangan **tidak dihapus**, hanya dinonaktifkan, supaya riwayat reservasi tetap utuh.

### 5.4 `jam_operasional`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_jam_operasional | PK | AI |
| id_lapangan | FK NOT NULL | → lapangan; ON DELETE CASCADE |
| hari | ENUM('senin','selasa','rabu','kamis','jumat','sabtu','minggu') | NOT NULL; UNIQUE bersama id_lapangan |
| jam_buka | TIME | NOT NULL |
| jam_tutup | TIME | NOT NULL, CHECK (jam_tutup > jam_buka) |

### 5.5 `tarif`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_tarif | PK | AI |
| id_lapangan | FK NOT NULL | → lapangan; ON DELETE CASCADE |
| kategori_jam | ENUM('biasa','sibuk') | NOT NULL |
| jam_mulai | TIME | NOT NULL |
| jam_selesai | TIME | NOT NULL, CHECK (jam_selesai > jam_mulai) |
| tarif_per_jam | DECIMAL(12,2) | NOT NULL, CHECK (>= 0) |

Rentang jam antar tarif pada satu lapangan **tidak boleh tumpang tindih** — diperiksa di aplikasi (Form Request/service) saat admin menyimpan.

### 5.6 `slot_terblokir`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_blokir | PK | AI |
| id_lapangan | FK NOT NULL | → lapangan; ON DELETE CASCADE |
| tanggal | DATE | NOT NULL |
| jam_mulai | TIME | NOT NULL |
| jam_selesai | TIME | NOT NULL, CHECK (jam_selesai > jam_mulai) |
| alasan | VARCHAR(255) | NOT NULL |
| id_pengguna | FK NOT NULL | → pengguna (admin pembuat); ON DELETE RESTRICT |

### 5.7 `reservasi`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_reservasi | PK | AI |
| kode_reservasi | VARCHAR(20) | NOT NULL, UNIQUE |
| id_pelanggan | FK NOT NULL | → pelanggan; ON DELETE RESTRICT |
| id_lapangan | FK NOT NULL | → lapangan; ON DELETE RESTRICT |
| tanggal_main | DATE | NOT NULL |
| jam_mulai | TIME | NOT NULL |
| jam_selesai | TIME | NOT NULL, CHECK (jam_selesai > jam_mulai) |
| lama_sewa | TINYINT UNSIGNED | NOT NULL, CHECK (> 0), satuan jam |
| total_biaya | DECIMAL(12,2) | NOT NULL, CHECK (>= 0) |
| nominal_dp | DECIMAL(12,2) | NOT NULL, CHECK (>= 0 AND <= total_biaya) |
| batas_waktu_bayar | DATETIME | NOT NULL |
| status_reservasi | ENUM('menunggu_pembayaran','menunggu_verifikasi','dikonfirmasi','dibatalkan','selesai','tidak_hadir') | NOT NULL, default `menunggu_pembayaran` |
| id_pembuat | FK NOT NULL | → pengguna (pelanggan sendiri / admin); ON DELETE RESTRICT |
| waktu_dibuat | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |

**Indeks gabungan** `(id_lapangan, tanggal_main, jam_mulai)` untuk pengecekan bentrok.

### 5.8 `rincian_reservasi`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_rincian | PK | AI |
| id_reservasi | FK NOT NULL | → reservasi; ON DELETE CASCADE |
| jam_mulai | TIME | NOT NULL; UNIQUE bersama id_reservasi |
| kategori_jam | ENUM('biasa','sibuk') | NOT NULL |
| tarif_diterapkan | DECIMAL(12,2) | NOT NULL, CHECK (>= 0) |

Satu baris = satu jam sewa. Tarif **disalin (snapshot)** sehingga total biaya tidak berubah walau tarif diperbarui kemudian.

### 5.9 `pembayaran`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_pembayaran | PK | AI |
| id_reservasi | FK NOT NULL | → reservasi; ON DELETE RESTRICT |
| jenis | ENUM('dp','pelunasan') | NOT NULL |
| metode | ENUM('transfer','tunai') | NOT NULL |
| jumlah | DECIMAL(12,2) | NOT NULL, CHECK (> 0) |
| bukti_pembayaran | VARCHAR(255) | NULL (kosong bila tunai dicatat admin) |
| status_verifikasi | ENUM('menunggu','disetujui','ditolak') | NOT NULL, default `menunggu` |
| alasan_penolakan | TEXT | NULL; **wajib** bila `ditolak` |
| id_pemverifikasi | FK NULL | → pengguna; ON DELETE SET NULL |
| waktu_bayar | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |
| waktu_verifikasi | DATETIME | NULL |

### 5.10 `pengajuan_perubahan`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_pengajuan | PK | AI |
| id_reservasi | FK NOT NULL | → reservasi; ON DELETE CASCADE |
| jenis | ENUM('pembatalan','perubahan_jadwal') | NOT NULL |
| tanggal_baru / jam_mulai_baru / jam_selesai_baru | DATE / TIME / TIME | NULL; **wajib** bila `perubahan_jadwal` |
| alasan | TEXT | NOT NULL |
| status | ENUM('menunggu','disetujui','ditolak') | NOT NULL, default `menunggu` |
| id_pemroses | FK NULL | → pengguna; ON DELETE SET NULL |
| waktu_pengajuan | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |
| waktu_diproses | DATETIME | NULL |

### 5.11 `riwayat_transaksi`
| Kolom | Tipe | Aturan |
|---|---|---|
| id_riwayat | PK | AI |
| id_reservasi | FK NOT NULL | → reservasi; ON DELETE CASCADE |
| id_pengguna | FK NULL | → pengguna; ON DELETE SET NULL (NULL = diubah scheduler) |
| status_sebelum | ENUM (6 status reservasi) | NULL pada pencatatan pertama |
| status_sesudah | ENUM (6 status reservasi) | NOT NULL |
| keterangan | VARCHAR(255) | NULL |
| waktu_perubahan | DATETIME | NOT NULL, default CURRENT_TIMESTAMP |

### 5.12 Tambahan yang disarankan: `pengaturan`
SRS (FTC-013-2, FTC-015-1) mensyaratkan persentase DP, lama batas waktu bayar, dan aturan batas pengajuan perubahan dapat diatur admin, tetapi **tidak ada tabelnya di laporan TPDB**. Usulan tabel key-value:

| Kolom | Tipe |
|---|---|
| id_pengaturan | PK |
| kunci | VARCHAR(50) UNIQUE |
| nilai | VARCHAR(255) |

Kunci awal: `persentase_dp` (mis. 30), `batas_waktu_bayar_menit` (mis. 120), `batas_ajukan_perubahan_jam` (mis. 24). Semua nilai ini **belum dikonfirmasi pengelola** — perlakukan sebagai parameter dan konfirmasi ke Telaga Futsal.

### 5.13 Relasi (ringkas dari ERD)
- lapangan 1:N jam_operasional, tarif, slot_terblokir, reservasi
- pengguna 1:N slot_terblokir (pembuat), reservasi (id_pembuat), pembayaran (pemverifikasi), pengajuan_perubahan (pemroses), riwayat_transaksi
- pengguna 1:0..1 pelanggan
- pelanggan 1:N reservasi
- reservasi 1:N rincian_reservasi, pembayaran, pengajuan_perubahan, riwayat_transaksi

> **Catatan inkonsistensi laporan** (putuskan sebelum membuat migrasi):
> 1. Narasi ERD menyebut `Tarif → Rincian_Reservasi` dan `Pelanggan → Riwayat_Transaksi`, tetapi struktur tabel tidak memiliki `id_tarif` di `rincian_reservasi` maupun `id_pelanggan` di `riwayat_transaksi`. Spesifikasi ini **mengikuti struktur tabel** (relasi pelanggan→riwayat didapat lewat reservasi). Perbarui narasi ERD agar konsisten.
> 2. Contoh kategori tarif di narasi ERD ("reguler dan malam") berbeda dari ENUM (`biasa`/`sibuk`). Pakai ENUM.
> 3. SRS menyatakan pelanggan wajib akun untuk memesan sendiri, sedangkan TPDB mengizinkan pelanggan tanpa akun **hanya** bila dicatat admin. Keduanya konsisten bila dipahami: tanpa akun = hanya lewat admin.
> 4. TPDB (F04) menyebut pilih "satu atau beberapa jam berurutan", SRS menyebut "jam mulai + lama sewa". Keduanya diimplementasikan sebagai jam mulai + lama sewa (jam berurutan).

## 6. Aturan Bisnis

**Alur status reservasi**

```
[dibuat] → menunggu_pembayaran
menunggu_pembayaran → menunggu_verifikasi   (bukti DP diunggah)
menunggu_pembayaran → dibatalkan            (lewat batas waktu / dibatalkan)
menunggu_verifikasi → dikonfirmasi          (admin setujui DP)
menunggu_verifikasi → menunggu_pembayaran   (admin tolak, batas waktu belum lewat → upload ulang)
menunggu_verifikasi → dibatalkan            (ditolak & batas waktu lewat → scheduler)
dikonfirmasi → selesai | tidak_hadir | dibatalkan
```

**Aturan inti**
1. **Cek bentrok** (dalam `DB::transaction` + `lockForUpdate`): tolak jika rentang jam beririsan dengan reservasi berstatus aktif (`menunggu_pembayaran`, `menunggu_verifikasi`, `dikonfirmasi`) atau dengan `slot_terblokir`. Kondisi irisan: `jam_mulai < akhir_baru AND jam_selesai > mulai_baru`.
2. **Validasi jam operasional**: seluruh rentang harus berada dalam `jam_buka`–`jam_tutup` hari tersebut, lapangan berstatus `aktif`, dan tanggal tidak boleh di masa lalu.
3. **Hitung biaya**: pecah rentang menjadi per jam → cari tarif yang mencakup jam itu → simpan di `rincian_reservasi` → `total_biaya` = jumlah `tarif_diterapkan`.
4. **DP**: `nominal_dp = total_biaya × persentase_dp / 100` (dibulatkan), harus ≤ `total_biaya`.
5. **Batas waktu bayar**: `batas_waktu_bayar = now() + batas_waktu_bayar_menit`.
6. **Kode reservasi**: unik, mis. `FTC-YYMMDD-XXXX` (acak/urut), maks. 20 karakter.
7. **Bukti bayar**: hanya JPG/PNG, maks. 2 MB; simpan di storage, path ke DB.
8. **Verifikasi**: setuju → status `dikonfirmasi`; tolak → wajib `alasan_penolakan`, status kembali `menunggu_pembayaran` selama `batas_waktu_bayar` belum lewat.
9. **Scheduler** (tiap menit): batalkan reservasi `menunggu_pembayaran`/`menunggu_verifikasi` yang melewati `batas_waktu_bayar`, catat riwayat dengan `id_pengguna = NULL`.
10. **Tidak hadir**: admin menandai → `jumlah_tidak_hadir` +1; admin dapat menetapkan `sering_tidak_hadir` berdasarkan jumlah.
11. **Pengajuan perubahan**: hanya boleh diajukan sebelum batas `batas_ajukan_perubahan_jam`. Perubahan jadwal yang disetujui harus cek bentrok pada jadwal baru, lalu perbarui reservasi + rincian + riwayat. Pembatalan yang disetujui → status `dibatalkan`.
12. **Pelunasan**: dicatat admin di lokasi (transfer/tunai) sebagai baris `pembayaran` jenis `pelunasan`.
13. **Okupansi** = `jam terpakai / jam tersedia × 100%`; jam terpakai dari reservasi berstatus `dikonfirmasi` atau `selesai`; jam tersedia dari `jam_operasional` dikurangi `slot_terblokir`.
14. **Keamanan**: kata sandi di-hash (bcrypt), halaman non-publik wajib login, akses dibatasi per peran, pelanggan hanya bisa melihat reservasinya sendiri (cek kepemilikan / Policy), input divalidasi server-side.

## 7. Struktur Proyek yang Disarankan

```
app/
  Http/Controllers/
    Auth/                      (Breeze)
    Publik/{BerandaController, JadwalController}
    Pelanggan/{ReservasiController, PembayaranController, PengajuanController}
    Admin/{DashboardController, LapanganController, JamOperasionalController,
           TarifController, BlokirSlotController, ReservasiController,
           PembayaranController, PengajuanController, PelangganController,
           PengaturanController}
    Pemilik/{LaporanController, OkupansiController}
  Http/Middleware/PeranMiddleware.php        (cek peran)
  Http/Requests/                             (Form Request per fitur)
  Models/                                    (1 model per tabel)
  Services/
    JadwalService.php          (slot, cek bentrok, jam operasional)
    TarifService.php           (hitung per jam, overlap tarif)
    ReservasiService.php       (buat, ubah status, catat riwayat)
    PembayaranService.php
    OkupansiService.php
  Console/Commands/BatalkanReservasiKedaluwarsa.php
database/{migrations, seeders}
resources/views/{layouts, publik, pelanggan, admin, pemilik, components}
routes/web.php
```

Logika bisnis ditaruh di **Service**, bukan di Controller, agar mudah diuji.

---

## 8. Rencana Sprint

Pembagian mengikuti tiga fitur utama pada SRS (bagian 2.5). Tiap sprint ± 2 minggu (sesuaikan).

### Sprint 0 — Persiapan & Fondasi
**Tujuan:** lingkungan siap, skema DB lengkap, autentikasi berperan berjalan.

- [ ] Instal Laravel, Breeze, Tailwind/Bootstrap; inisialisasi Git/GitHub
- [ ] Konfigurasi `.env` (MySQL, timezone `Asia/Jakarta`, locale `id`)
- [ ] Migrasi **semua** tabel (5.1–5.12) beserta CHECK, indeks gabungan, dan FK
- [ ] Model Eloquent + relasi + casts
- [ ] Seeder: 1 admin, 1 pemilik, beberapa pelanggan, 2–3 lapangan, jam operasional, tarif, pengaturan awal
- [ ] `PeranMiddleware` + layout dasar per peran (pelanggan responsif, admin/pemilik dashboard laptop)
- [ ] Komponen UI: tombol Primary/Secondary/Danger, badge status, indikator loading

**Selesai bila:** `php artisan migrate:fresh --seed` sukses; tiap peran login dan diarahkan ke halamannya; akses lintas peran ditolak (403).

---

### Sprint 1 — Reservasi & Pengelolaan Jadwal Lapangan
**Fitur:** FTC-001, 002, 003, 005, 007, 008, 009, 010, 012 (+ bagian FTC-004 yaitu tampil nominal DP & sisa waktu)

**Pelanggan**
- [ ] FTC-001: daftar akun (membuat `pengguna` peran pelanggan + baris `pelanggan`), login, logout
- [ ] FTC-002: halaman daftar lapangan (cari berdasarkan tanggal main, nama lapangan, kategori jam); jadwal per tanggal dengan status slot (tersedia/terisi/tutup/dipilih) dan tarif tiap jam; dapat diakses tanpa login
- [ ] FTC-003: pilih lapangan, tanggal, jam mulai, lama sewa → ringkasan (rincian tarif per jam, total, DP, batas bayar) → konfirmasi → simpan reservasi `menunggu_pembayaran` + kode reservasi. Slot terisi ditolak; belum login diarahkan ke login/daftar (dan kembali ke pilihan setelah login)
- [ ] FTC-005: daftar & detail reservasi milik sendiri, status, riwayat status
- [ ] Tampilkan nominal DP, sisa waktu (countdown), nomor rekening (salin) pada detail reservasi

**Admin**
- [ ] FTC-007: login/logout admin
- [ ] FTC-008: CRUD lapangan (nonaktifkan, bukan hapus; unggah foto), atur jam operasional per hari
- [ ] FTC-009: blokir slot (tanggal, jam, alasan); cegah memblokir jam yang sudah punya reservasi aktif (beri peringatan)
- [ ] FTC-010: daftar reservasi + filter (tanggal, lapangan, status); buat reservasi atas nama pelanggan (telepon/langsung, boleh tanpa akun, cek bentrok tetap berlaku); batalkan/ubah jadwal dengan alasan + cek bentrok; tandai selesai/tidak hadir
- [ ] FTC-012: command `reservasi:batalkan-kedaluwarsa` + jadwal tiap menit, catat riwayat tanpa pelaku

**Sistem (F16)**
- [ ] `JadwalService`: generate slot, cek bentrok dalam transaksi + `lockForUpdate`
- [ ] `ReservasiService`: buat reservasi, hitung biaya dari tarif (seeded), catat `riwayat_transaksi` di setiap perubahan status

**Pengujian**
- [ ] Dua permintaan bersamaan pada slot sama → hanya satu berhasil
- [ ] Reservasi melintasi batas jam biasa → jam sibuk dihitung per jam
- [ ] Scheduler membatalkan reservasi kedaluwarsa dan slot terbuka lagi
- [ ] Pelanggan A tidak bisa membuka reservasi pelanggan B

**Selesai bila:** alur *cek jadwal → pesan → dapat kode reservasi* berjalan end-to-end, admin dapat membuat reservasi manual, dan tidak ada bentrok jadwal.

---

### Sprint 2 — Pembayaran, Tarif, dan Pelanggan
**Fitur:** FTC-004, 006, 011, 013, 014, 015

**Pelanggan**
- [ ] FTC-004: unggah bukti DP (JPG/PNG ≤ 2 MB, validasi server) → baris `pembayaran` (`dp`, `transfer`, `menunggu`) → status reservasi `menunggu_verifikasi`; unggah ulang setelah ditolak selama batas waktu belum lewat
- [ ] FTC-006: baca aturan pembatalan/perubahan; ajukan pembatalan atau perubahan jadwal (tanggal/jam baru + alasan) sesuai batas waktu aturan

**Admin**
- [ ] FTC-011: daftar reservasi `menunggu_verifikasi`, lihat bukti, cocokkan nominal DP, **setujui** (→ `dikonfirmasi`, catat pemverifikasi & waktu) atau **tolak** dengan alasan wajib; catat DP/pelunasan langsung (tunai/transfer) dengan `bukti_pembayaran` NULL
- [ ] FTC-013: kelola tarif jam biasa/sibuk per lapangan (validasi tidak tumpang tindih); atur persentase DP dan lama batas waktu bayar (tabel `pengaturan`); total biaya otomatis
- [ ] FTC-014: daftar & edit data pelanggan + riwayat sewa; tandai `sering_tidak_hadir` berdasarkan `jumlah_tidak_hadir`
- [ ] FTC-015: atur aturan batas pengajuan reschedule/pembatalan
- [ ] Proses pengajuan perubahan (setujui/tolak); persetujuan perubahan jadwal wajib cek bentrok jadwal baru; semua tercatat di riwayat

**Sistem**
- [ ] `PembayaranService` (transaksi: simpan pembayaran + ubah status + riwayat)
- [ ] Perubahan tarif tidak memengaruhi reservasi lama (snapshot di `rincian_reservasi`)

**Pengujian**
- [ ] Unggah berkas > 2 MB / bukan gambar ditolak
- [ ] Penolakan tanpa alasan ditolak validasi
- [ ] Tolak setelah batas waktu lewat → dibatalkan otomatis oleh scheduler
- [ ] Ubah tarif → total reservasi lama tetap
- [ ] Tarif dengan rentang jam tumpang tindih ditolak

**Selesai bila:** siklus *pesan → bayar DP → verifikasi → dikonfirmasi → pelunasan di lokasi* lengkap, serta pengajuan perubahan/pembatalan terproses.

---

### Sprint 3 — Dashboard, Laporan Pendapatan, dan Analisis Okupansi
**Fitur:** FTC-016, 017, 018, 019, 020

**Admin**
- [ ] FTC-016: dashboard — ringkasan status reservasi (jumlah per status, reservasi hari ini, menunggu verifikasi, pengajuan menunggu) dan riwayat transaksi terbaru

**Pemilik (hanya-baca)**
- [ ] FTC-017: login/logout pemilik
- [ ] FTC-018: pendapatan harian & bulanan; jumlah reservasi per periode dan rentang tanggal (filter tanggal)
- [ ] FTC-019: grafik (Chart.js) jam paling ramai dan paling sepi; tingkat okupansi per lapangan (rumus bagian 6 no. 13)
- [ ] FTC-020: perbandingan pemakaian & pendapatan antarperiode; ekspor laporan CSV/Excel/PDF

**Sistem**
- [ ] `OkupansiService` (query agregasi; gunakan indeks, pertimbangkan cache)
- [ ] Definisi pendapatan dibakukan: jumlah `pembayaran` berstatus `disetujui` (atau total reservasi `dikonfirmasi/selesai`) — **konfirmasi ke dosen/klien**

**Pengujian**
- [ ] Hitung manual okupansi contoh data → sama dengan hasil sistem
- [ ] Pemilik tidak bisa mengubah data (route POST/PUT/DELETE ditolak)
- [ ] File ekspor terbuka di Excel/PDF reader

**Selesai bila:** pemilik dapat membaca laporan, grafik, dan perbandingan periode serta mengekspornya.

---

### Sprint Penutup — Pengujian, Perbaikan, Dokumentasi
- [ ] Uji fungsional (black-box) seluruh FTC-xxx-x, catat ke tabel hasil uji
- [ ] Uji keamanan dasar: akses lintas peran, IDOR reservasi, upload berkas berbahaya, CSRF
- [ ] Uji responsif ponsel (pelanggan) dan laptop (admin/pemilik)
- [ ] Rapikan UX: pesan error bahasa Indonesia, loading state, konfirmasi aksi Danger
- [ ] Dokumentasi pengguna: panduan pelanggan, aturan pembatalan, panduan admin, panduan pemilik, penanganan kendala
- [ ] Finalisasi seeder demo, README, tautan Figma & ERD

---

## 9. Peta Kebutuhan → Sprint (Traceability)

| ID Fitur | Fitur | Sprint |
|---|---|---|
| FTC-001 | Daftar, login, logout pelanggan | 1 |
| FTC-002 | Info lapangan & cek jadwal | 1 |
| FTC-003 | Pemesanan lapangan | 1 |
| FTC-004 | Bayar DP & unggah bukti | 1 (tampilan) + 2 (unggah) |
| FTC-005 | Status & riwayat reservasi | 1 |
| FTC-006 | Pengajuan pembatalan/perubahan | 2 |
| FTC-007 | Login/logout admin | 1 |
| FTC-008 | Kelola lapangan & jam operasional | 1 |
| FTC-009 | Jadwal & blokir slot | 1 |
| FTC-010 | Kelola reservasi | 1 |
| FTC-011 | Verifikasi DP & pelunasan | 2 |
| FTC-012 | Pembatalan otomatis | 1 |
| FTC-013 | Tarif & pengaturan DP | 2 |
| FTC-014 | Data pelanggan & penanda tidak hadir | 2 |
| FTC-015 | Aturan reschedule/pembatalan | 2 |
| FTC-016 | Dashboard pengelola | 3 |
| FTC-017 | Login/logout pemilik | 3 |
| FTC-018 | Laporan pendapatan & jumlah reservasi | 3 |
| FTC-019 | Analisis okupansi & grafik | 3 |
| FTC-020 | Perbandingan periode & ekspor | 3 |

> Ketergantungan: Sprint 1 butuh data tarif untuk hitung biaya. Pakai tarif dari seeder dulu; CRUD tarif (FTC-013) menyusul di Sprint 2.

## 10. Daftar Rute (rancangan)

**Publik:** `GET /` beranda · `GET /lapangan` daftar + pencarian · `GET /lapangan/{id}/jadwal?tanggal=` jadwal · `GET /daftar`, `/masuk`, `POST /keluar`

**Pelanggan** (`auth`, peran pelanggan):
`GET /pelanggan/reservasi` · `POST /pelanggan/reservasi/ringkasan` · `POST /pelanggan/reservasi` · `GET /pelanggan/reservasi/{kode}` · `POST /pelanggan/reservasi/{kode}/bukti` · `POST /pelanggan/reservasi/{kode}/pengajuan`

**Admin** (`/admin/...`): `dashboard` · resource `lapangan`, `lapangan/{id}/jam-operasional`, `lapangan/{id}/tarif`, `blokir-slot`, `reservasi` (+ `reservasi/baru`, `{id}/tandai`, `{id}/jadwal`), `pembayaran` (+ `{id}/setujui`, `{id}/tolak`, `reservasi/{id}/pelunasan`), `pengajuan` (+ `{id}/setujui`, `{id}/tolak`), `pelanggan`, `pengaturan`

**Pemilik** (`/pemilik/...`): `laporan/pendapatan` · `laporan/reservasi` · `okupansi` · `perbandingan` · `ekspor/{csv|xlsx|pdf}`

## 11. Parameter yang Harus Dikonfirmasi

Belum tersedia dari Telaga Futsal (SRS 2.5 butir f), ditandai sebagai parameter rancangan:
- Jumlah lapangan, tarif jam biasa & sibuk, rentang jam sibuk
- Jam operasional tiap hari
- Persentase DP
- Lama batas waktu pembayaran
- Aturan batas pengajuan perubahan/pembatalan, dan ambang "sering tidak hadir"
- Nomor rekening (wireframe memakai BCA)
- Definisi pendapatan untuk laporan

## 12. Definition of Done (per fitur)

1. Memenuhi semua baris kebutuhan `FTC-xxx-x` terkait.
2. Validasi server-side + pesan error bahasa Indonesia.
3. Hak akses diuji (peran & kepemilikan data).
4. Perubahan status tercatat di `riwayat_transaksi`.
5. Tampilan rapi di ponsel (pelanggan) / laptop (admin, pemilik).
6. Lolos skenario uji sprint dan ter-commit ke GitHub dengan pesan commit jelas.
