<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Reservasi;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function pendapatan(): View
    {
        $totalReservasiAktif = Reservasi::whereIn('status_reservasi', ['dikonfirmasi', 'selesai'])->count();
        $estimasiPendapatan = Reservasi::whereIn('status_reservasi', ['dikonfirmasi', 'selesai'])->sum('total_biaya');

        return view('pemilik.laporan.pendapatan', compact('totalReservasiAktif', 'estimasiPendapatan'));
    }
}
