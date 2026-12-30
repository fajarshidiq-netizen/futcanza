<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\PengajuanPerubahan;
use App\Models\Reservasi;
use App\Models\RiwayatTransaksi;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $jumlahStatusMentah = Reservasi::query()
            ->selectRaw('status_reservasi, COUNT(*) as jumlah')
            ->groupBy('status_reservasi')
            ->pluck('jumlah', 'status_reservasi');

        $jumlahPerStatus = collect(Reservasi::DAFTAR_STATUS)
            ->map(fn ($label, $kode) => [
                'kode' => $kode,
                'label' => $label,
                'jumlah' => (int) ($jumlahStatusMentah[$kode] ?? 0),
            ])
            ->values();

        $ringkasan = [
            'reservasi_hari_ini' => Reservasi::whereDate('tanggal_main', today())->count(),
            'total_reservasi' => (int) $jumlahStatusMentah->sum(),
            'menunggu_pembayaran' => (int) ($jumlahStatusMentah['menunggu_pembayaran'] ?? 0),
            'menunggu_verifikasi' => (int) ($jumlahStatusMentah['menunggu_verifikasi'] ?? 0),
            'dikonfirmasi' => (int) ($jumlahStatusMentah['dikonfirmasi'] ?? 0),
            'pengajuan_menunggu' => PengajuanPerubahan::where('status', 'menunggu')->count(),
            'lapangan_aktif' => Lapangan::where('status', 'aktif')->count(),
            'qris_menunggu' => Pembayaran::where('metode', 'qris')->where('status_verifikasi', 'menunggu')->count(),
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

        $daftarLapangan = Lapangan::withCount(['jamOperasional', 'tarif'])
            ->orderBy('nama_lapangan')
            ->get();

        return view('admin.dashboard', compact(
            'ringkasan',
            'jumlahPerStatus',
            'reservasiHariIni',
            'riwayatTerbaru',
            'daftarLapangan'
        ));
    }
}
