<?php

use App\Http\Controllers\Admin\BlokirSlotController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\JamOperasionalController;
use App\Http\Controllers\Admin\LapanganController as AdminLapanganController;
use App\Http\Controllers\Admin\ReservasiController as AdminReservasiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Pelanggan\ReservasiController as PelangganReservasiController;
use App\Http\Controllers\Pemilik\LaporanController as PemilikLaporanController;
use App\Http\Controllers\Publik\BerandaController;
use App\Http\Controllers\Publik\JadwalController;
use Illuminate\Support\Facades\Route;

// Publik (dapat diakses tanpa login)
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/lapangan', [JadwalController::class, 'index'])->name('lapangan.index');
Route::get('/lapangan/{lapangan}/jadwal', [JadwalController::class, 'jadwal'])->name('lapangan.jadwal');
Route::post('/lapangan/siapkan-pemesanan', [JadwalController::class, 'siapkanPemesanan'])->name('lapangan.siapkan');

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

        // Blokir Slot
        Route::get('/blokir-slot', [BlokirSlotController::class, 'index'])->name('blokir-slot.index');
        Route::post('/blokir-slot', [BlokirSlotController::class, 'store'])->name('blokir-slot.store');
        Route::delete('/blokir-slot/{blokirSlot}', [BlokirSlotController::class, 'destroy'])->name('blokir-slot.destroy');

        // Kelola Reservasi (termasuk reservasi manual walk-in/telepon)
        Route::get('/reservasi', [AdminReservasiController::class, 'index'])->name('reservasi.index');
        Route::get('/reservasi/baru', [AdminReservasiController::class, 'create'])->name('reservasi.create');
        Route::post('/reservasi', [AdminReservasiController::class, 'store'])->name('reservasi.store');
        Route::get('/reservasi/{reservasi}', [AdminReservasiController::class, 'show'])->name('reservasi.show');
        Route::post('/reservasi/{reservasi}/tandai', [AdminReservasiController::class, 'tandai'])->name('reservasi.tandai');
        Route::post('/reservasi/{reservasi}/jadwal', [AdminReservasiController::class, 'ubahJadwal'])->name('reservasi.jadwal');
    });

// Pemilik (hanya-baca)
Route::prefix('pemilik')
    ->name('pemilik.')
    ->middleware(['auth', 'peran:pemilik'])
    ->group(function () {
        Route::get('/laporan/pendapatan', [PemilikLaporanController::class, 'pendapatan'])->name('laporan.pendapatan');
    });
