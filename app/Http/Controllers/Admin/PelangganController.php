<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SimpanPelangganRequest;
use App\Models\Pelanggan;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $sering = $request->query('sering_tidak_hadir', '');

        $daftarPelanggan = Pelanggan::with('pengguna')
            ->withCount('reservasi')
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama_pelanggan', 'like', "%{$cari}%")
                        ->orWhere('nomor_telepon', 'like', "%{$cari}%")
                        ->orWhereHas('pengguna', fn ($p) => $p->where('email', 'like', "%{$cari}%"));
                });
            })
            ->when($sering === '1', fn ($q) => $q->where('sering_tidak_hadir', true))
            ->when($sering === '0', fn ($q) => $q->where('sering_tidak_hadir', false))
            ->orderByDesc('sering_tidak_hadir')
            ->orderBy('nama_pelanggan')
            ->paginate(15)
            ->withQueryString();

        $ambang = max(1, (int) Pengaturan::ambil('ambang_sering_tidak_hadir', 3));

        return view('admin.pelanggan.index', compact('daftarPelanggan', 'cari', 'sering', 'ambang'));
    }

    public function show(Pelanggan $pelanggan): View
    {
        $pelanggan->load('pengguna');

        $riwayatReservasi = $pelanggan->reservasi()
            ->with(['lapangan', 'pembayaran'])
            ->orderByDesc('tanggal_main')
            ->orderByDesc('jam_mulai')
            ->paginate(10);

        $ambang = max(1, (int) Pengaturan::ambil('ambang_sering_tidak_hadir', 3));

        return view('admin.pelanggan.show', compact('pelanggan', 'riwayatReservasi', 'ambang'));
    }

    public function edit(Pelanggan $pelanggan): View
    {
        $pelanggan->load('pengguna');
        $ambang = max(1, (int) Pengaturan::ambil('ambang_sering_tidak_hadir', 3));

        return view('admin.pelanggan.edit', compact('pelanggan', 'ambang'));
    }

    public function update(SimpanPelangganRequest $request, Pelanggan $pelanggan): RedirectResponse
    {
        $data = $request->validated();
        $data['sering_tidak_hadir'] = (bool) ($data['sering_tidak_hadir'] ?? false);

        $pelanggan->update($data);

        return redirect()->route('admin.pelanggan.show', $pelanggan)
            ->with('sukses', 'Data pelanggan berhasil diperbarui.');
    }

    public function terapkanAmbang(Pelanggan $pelanggan): RedirectResponse
    {
        $ambang = max(1, (int) Pengaturan::ambil('ambang_sering_tidak_hadir', 3));
        $sering = (int) $pelanggan->jumlah_tidak_hadir >= $ambang;

        $pelanggan->update(['sering_tidak_hadir' => $sering]);

        $pesan = $sering
            ? "Pelanggan ditandai sering tidak hadir karena sudah {$pelanggan->jumlah_tidak_hadir} kali (ambang {$ambang})."
            : "Pelanggan belum mencapai ambang {$ambang} kali tidak hadir sehingga tanda sering tidak hadir dimatikan.";

        return back()->with('sukses', $pesan);
    }
}
