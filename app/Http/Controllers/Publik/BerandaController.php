<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\Pengaturan;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        $lapanganAktif = Lapangan::aktif()
            ->with(['tarif' => fn ($q) => $q->orderBy('tarif_per_jam')])
            ->orderBy('nama_lapangan')
            ->get();

        $persentaseDp = (int) Pengaturan::ambil('persentase_dp', 30);

        return view('publik.beranda', compact('lapanganAktif', 'persentaseDp'));
    }
}
