<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SimpanLapanganRequest;
use App\Models\JamOperasional;
use App\Models\Lapangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LapanganController extends Controller
{
    public function index(): View
    {
        $daftarLapangan = Lapangan::withCount(['jamOperasional', 'tarif'])
            ->orderBy('nama_lapangan')
            ->get();

        return view('admin.lapangan.index', compact('daftarLapangan'));
    }

    public function create(): View
    {
        return view('admin.lapangan.form', ['lapangan' => new Lapangan(['status' => 'aktif'])]);
    }

    public function store(SimpanLapanganRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('lapangan', 'public');
        }

        $lapangan = DB::transaction(function () use ($data) {
            $lapangan = Lapangan::create($data);

            // Inisialisasi jam operasional default 08:00 - 23:00 agar lapangan baru langsung punya jadwal dasar.
            foreach (array_keys(JamOperasional::DAFTAR_HARI) as $hari) {
                JamOperasional::create([
                    'id_lapangan' => $lapangan->id_lapangan,
                    'hari' => $hari,
                    'jam_buka' => '08:00:00',
                    'jam_tutup' => '23:00:00',
                ]);
            }

            return $lapangan;
        });

        return redirect()->route('admin.lapangan.index')
            ->with('sukses', "Lapangan {$lapangan->nama_lapangan} berhasil ditambahkan.");
    }

    public function edit(Lapangan $lapangan): View
    {
        return view('admin.lapangan.form', compact('lapangan'));
    }

    public function update(SimpanLapanganRequest $request, Lapangan $lapangan): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto')) {
            if ($lapangan->foto && Storage::disk('public')->exists($lapangan->foto)) {
                Storage::disk('public')->delete($lapangan->foto);
            }
            $data['foto'] = $request->file('foto')->store('lapangan', 'public');
        }

        $lapangan->update($data);

        return redirect()->route('admin.lapangan.index')
            ->with('sukses', "Data {$lapangan->nama_lapangan} berhasil diperbarui.");
    }

    /**
     * Lapangan tidak dihapus agar riwayat reservasi tetap utuh, hanya diaktifkan/dinonaktifkan.
     */
    public function toggleStatus(Lapangan $lapangan): RedirectResponse
    {
        $statusBaru = $lapangan->status === 'aktif' ? 'nonaktif' : 'aktif';
        $lapangan->update(['status' => $statusBaru]);

        $label = $statusBaru === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('sukses', "{$lapangan->nama_lapangan} berhasil {$label}.");
    }
}
