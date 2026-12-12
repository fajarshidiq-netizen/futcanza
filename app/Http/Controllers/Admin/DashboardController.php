<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\Reservasi;
use App\Models\RiwayatTransaksi;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $ringkasan = [
            'reservasi_hari_ini' => Reservasi::whereDate('tanggal_main', today())->count(),
            'menunggu_pembayaran' => Reservasi::where('status_reservasi', 'menunggu_pembayaran')->count(),
            'dikonfirmasi' => Reservasi::where('status_reservasi', 'dikonfirmasi')->count(),
            'lapangan_aktif' => Lapangan::where('status', 'aktif')->count(),
        ];

        $reservasiHariIni = Reservasi::with(['lapangan', 'pelanggan'])
            ->whereDate('tanggal_main', today())
            ->orderBy('jam_mulai')
            ->limit(8)
            ->get();

        $riwayatTerbaru = RiwayatTransaksi::with(['reservasi', 'pengguna'])
            ->orderByDesc('waktu_perubahan')
            ->orderByDesc('id_riwayat')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('ringkasan', 'reservasiHariIni', 'riwayatTerbaru'));
    }
}
