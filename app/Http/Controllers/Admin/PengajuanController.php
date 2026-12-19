<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TolakPengajuanRequest;
use App\Models\PengajuanPerubahan;
use App\Services\PengajuanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function __construct(
        private readonly PengajuanService $pengajuanService
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'menunggu');
        $jenis = $request->query('jenis', '');

        $daftarPengajuan = PengajuanPerubahan::with([
            'reservasi.pelanggan',
            'reservasi.lapangan',
            'pemroses',
        ])
            ->when(in_array($status, ['menunggu', 'disetujui', 'ditolak'], true), fn ($q) => $q->where('status', $status))
            ->when(in_array($jenis, ['pembatalan', 'perubahan_jadwal'], true), fn ($q) => $q->where('jenis', $jenis))
            ->orderByRaw("FIELD(status, 'menunggu', 'disetujui', 'ditolak')")
            ->orderByDesc('waktu_pengajuan')
            ->paginate(15)
            ->withQueryString();

        $ringkasan = [
            'menunggu' => PengajuanPerubahan::where('status', 'menunggu')->count(),
            'disetujui' => PengajuanPerubahan::where('status', 'disetujui')->count(),
            'ditolak' => PengajuanPerubahan::where('status', 'ditolak')->count(),
        ];

        return view('admin.pengajuan.index', compact('daftarPengajuan', 'status', 'jenis', 'ringkasan'));
    }

    public function setujui(PengajuanPerubahan $pengajuan): RedirectResponse
    {
        try {
            $this->pengajuanService->setujui($pengajuan, request()->user());
        } catch (DomainException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Pengajuan disetujui dan perubahan telah diterapkan pada reservasi.');
    }

    public function tolak(TolakPengajuanRequest $request, PengajuanPerubahan $pengajuan): RedirectResponse
    {
        try {
            $this->pengajuanService->tolak(
                $pengajuan,
                $request->user(),
                $request->string('alasan_penolakan')->trim()->toString()
            );
        } catch (DomainException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Pengajuan ditolak dan alasan telah dicatat pada riwayat.');
    }
}
