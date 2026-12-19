<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\JamOperasionalController;
use App\Http\Controllers\Admin\LapanganController as AdminLapanganController;
use App\Http\Controllers\Admin\PelangganController as AdminPelangganController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\PengajuanController as AdminPengajuanController;
use App\Http\Controllers\Admin\PengaturanController as AdminPengaturanController;
use App\Http\Controllers\Admin\ReservasiController as AdminReservasiController;
use App\Http\Controllers\Admin\TarifController as AdminTarifController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\Pelanggan\PembayaranController as PelangganPembayaranController;
use App\Http\Controllers\Pelanggan\PengajuanController as PelangganPengajuanController;
use App\Http\Controllers\Pelanggan\ReservasiController as PelangganReservasiController;
use App\Http\Controllers\Pemilik\LaporanController as PemilikLaporanController;
use App\Http\Controllers\Pemilik\OkupansiController as PemilikOkupansiController;
use App\Http\Controllers\Publik\BerandaController;
use App\Http\Controllers\Publik\JadwalController;
use Illuminate\Support\Facades\Route;

// Publik (dapat diakses tanpa login)
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/lapangan', [JadwalController::class, 'index'])->name('lapangan.index');
Route::get('/lapangan/{lapangan}/jadwal', [JadwalController::class, 'jadwal'])->name('lapangan.jadwal');
Route::post('/lapangan/siapkan-pemesanan', [JadwalController::class, 'siapkanPemesanan'])->name('lapangan.siapkan');

// Callback pembayaran QRIS dari Midtrans (tanpa CSRF, diverifikasi lewat signature)
Route::post('/webhook/midtrans', [MidtransWebhookController::class, 'handle'])->name('webhook.midtrans');

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/daftar', [AuthController::class, 'tampilDaftar'])->name('daftar');
    Route::post('/daftar', [AuthController::class, 'daftar'])->name('daftar.proses');
    Route::get('/masuk', [AuthController::class, 'tampilMasuk'])->name('masuk');
    Route::post('/masuk', [AuthController::class, 'masuk'])->name('masuk.proses');
});

Route::post('/keluar', [AuthController::class, 'keluar'])
    ->middleware('auth')
    ->name('keluar');

// Pelanggan
Route::prefix('pelanggan')
    ->name('pelanggan.')
    ->middleware(['auth', 'peran:pelanggan'])
    ->group(function () {
        Route::get('/reservasi', [PelangganReservasiController::class, 'index'])->name('reservasi.index');
        Route::match(['get', 'post'], '/reservasi/ringkasan', [PelangganReservasiController::class, 'ringkasan'])->name('reservasi.ringkasan');
        Route::post('/reservasi', [PelangganReservasiController::class, 'store'])->name('reservasi.store');
        Route::get('/reservasi/{reservasi}', [PelangganReservasiController::class, 'show'])->name('reservasi.show');
        Route::post('/reservasi/{reservasi}/bayar', [PelangganPembayaranController::class, 'mulai'])->name('reservasi.bayar');
        Route::get('/pembayaran/{pembayaran}', [PelangganPembayaranController::class, 'halaman'])->name('pembayaran.qris');
        Route::post('/pembayaran/{pembayaran}/simulasi', [PelangganPembayaranController::class, 'simulasiSelesai'])->name('pembayaran.simulasi');
        Route::post('/reservasi/{reservasi}/pengajuan', [PelangganPengajuanController::class, 'store'])->name('reservasi.pengajuan');
    });

// Admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'peran:admin'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Lapangan (tidak dihapus, hanya nonaktif) & Jam Operasional
        Route::get('/lapangan', [AdminLapanganController::class, 'index'])->name('lapangan.index');
        Route::get('/lapangan/tambah', [AdminLapanganController::class, 'create'])->name('lapangan.create');
        Route::post('/lapangan', [AdminLapanganController::class, 'store'])->name('lapangan.store');
        Route::get('/lapangan/{lapangan}/ubah', [AdminLapanganController::class, 'edit'])->name('lapangan.edit');
        Route::put('/lapangan/{lapangan}', [AdminLapanganController::class, 'update'])->name('lapangan.update');
        Route::patch('/lapangan/{lapangan}/status', [AdminLapanganController::class, 'toggleStatus'])->name('lapangan.toggle-status');

        Route::get('/lapangan/{lapangan}/jam-operasional', [JamOperasionalController::class, 'edit'])->name('jam-operasional.edit');
        Route::put('/lapangan/{lapangan}/jam-operasional', [JamOperasionalController::class, 'update'])->name('jam-operasional.update');

        // Tarif per lapangan (FTC-013)
        Route::get('/lapangan/{lapangan}/tarif', [AdminTarifController::class, 'index'])->name('tarif.index');
        Route::post('/lapangan/{lapangan}/tarif', [AdminTarifController::class, 'store'])->name('tarif.store');
        Route::put('/tarif/{tarif}', [AdminTarifController::class, 'update'])->name('tarif.update');
        Route::delete('/tarif/{tarif}', [AdminTarifController::class, 'destroy'])->name('tarif.destroy');

        // Kelola Reservasi (termasuk reservasi manual walk-in/telepon)
        Route::get('/reservasi', [AdminReservasiController::class, 'index'])->name('reservasi.index');
        Route::get('/reservasi/baru', [AdminReservasiController::class, 'create'])->name('reservasi.create');
        Route::post('/reservasi', [AdminReservasiController::class, 'store'])->name('reservasi.store');
        Route::get('/reservasi/{reservasi}', [AdminReservasiController::class, 'show'])->name('reservasi.show');
        Route::post('/reservasi/{reservasi}/tandai', [AdminReservasiController::class, 'tandai'])->name('reservasi.tandai');
        Route::post('/reservasi/{reservasi}/jadwal', [AdminReservasiController::class, 'ubahJadwal'])->name('reservasi.jadwal');
        Route::post('/reservasi/{reservasi}/pembayaran', [AdminPembayaranController::class, 'catat'])->name('reservasi.pembayaran');

        // Pengajuan pembatalan/perubahan jadwal (FTC-006 & FTC-015)
        Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan.index');
        Route::post('/pengajuan/{pengajuan}/setujui', [AdminPengajuanController::class, 'setujui'])->name('pengajuan.setujui');
        Route::post('/pengajuan/{pengajuan}/tolak', [AdminPengajuanController::class, 'tolak'])->name('pengajuan.tolak');

        // Data pelanggan & penanda tidak hadir (FTC-014)
        Route::get('/pelanggan', [AdminPelangganController::class, 'index'])->name('pelanggan.index');
        Route::get('/pelanggan/{pelanggan}', [AdminPelangganController::class, 'show'])->name('pelanggan.show');
        Route::get('/pelanggan/{pelanggan}/ubah', [AdminPelangganController::class, 'edit'])->name('pelanggan.edit');
        Route::put('/pelanggan/{pelanggan}', [AdminPelangganController::class, 'update'])->name('pelanggan.update');
        Route::patch('/pelanggan/{pelanggan}/terapkan-ambang', [AdminPelangganController::class, 'terapkanAmbang'])->name('pelanggan.terapkan-ambang');

        // Pengaturan parameter sistem (FTC-013 & FTC-015)
        Route::get('/pengaturan', [AdminPengaturanController::class, 'edit'])->name('pengaturan.edit');
        Route::put('/pengaturan', [AdminPengaturanController::class, 'update'])->name('pengaturan.update');
    });

// Pemilik (hanya-baca)
Route::prefix('pemilik')
    ->name('pemilik.')
    ->middleware(['auth', 'peran:pemilik'])
    ->group(function () {
        Route::get('/laporan/pendapatan', [PemilikLaporanController::class, 'pendapatan'])->name('laporan.pendapatan');
        Route::get('/laporan/reservasi', [PemilikLaporanController::class, 'reservasi'])->name('laporan.reservasi');
        Route::get('/okupansi', [PemilikOkupansiController::class, 'index'])->name('okupansi.index');
        Route::get('/perbandingan', [PemilikLaporanController::class, 'perbandingan'])->name('perbandingan');
        Route::get('/ekspor/{format}', [PemilikLaporanController::class, 'ekspor'])
            ->whereIn('format', ['csv', 'xlsx', 'pdf'])
            ->name('ekspor');

        // Panel pemilik hanya-baca: semua upaya perubahan data ditolak.
        Route::match(['post', 'put', 'patch', 'delete'], '/{jalur?}', function () {
            abort(403, 'Panel pemilik bersifat baca-saja. Perubahan data hanya dapat dilakukan admin.');
        })->where('jalur', '.*');
    });
