<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SimpanBlokirSlotRequest;
use App\Models\Lapangan;
use App\Models\SlotTerblokir;
use App\Services\JadwalService;
use App\Support\Format;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BlokirSlotController extends Controller
{
    public function __construct(
        private readonly JadwalService $jadwalService
    ) {}

    public function index(Request $request): View
    {
        $idLapangan = $request->query('id_lapangan');
        $tanggal = $request->query('tanggal');

        $daftarBlokir = SlotTerblokir::with(['lapangan', 'pembuat'])
            ->when($idLapangan, fn ($q) => $q->where('id_lapangan', $idLapangan))
            ->when($tanggal, fn ($q) => $q->whereDate('tanggal', $tanggal))
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->paginate(12)
            ->withQueryString();

        $daftarLapangan = Lapangan::aktif()->orderBy('nama_lapangan')->get();

        return view('admin.blokir-slot.index', compact('daftarBlokir', 'daftarLapangan', 'idLapangan', 'tanggal'));
    }

    public function store(SimpanBlokirSlotRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $jamMulai = $data['jam_mulai'] . ':00';
        $jamSelesai = $data['jam_selesai'] . ':00';

        try {
            DB::transaction(function () use ($request, $data, $jamMulai, $jamSelesai) {
                Lapangan::where('id_lapangan', $data['id_lapangan'])->lockForUpdate()->firstOrFail();

                $bentrok = $this->jadwalService->cekBentrokUntukBlokir(
                    (int) $data['id_lapangan'],
                    $data['tanggal'],
                    $jamMulai,
                    $jamSelesai
                );

                if ($bentrok) {
                    throw new DomainException(sprintf(
                        'Peringatan: Tidak dapat memblokir slot karena bentrok dengan reservasi aktif %s (%s – %s, atas nama %s).',
                        $bentrok->kode_reservasi,
                        Format::jam($bentrok->jam_mulai),
                        Format::jam($bentrok->jam_selesai),
                        $bentrok->pelanggan?->nama_pelanggan ?? 'Pelanggan'
                    ));
                }

                SlotTerblokir::create([
                    'id_lapangan' => $data['id_lapangan'],
                    'tanggal' => $data['tanggal'],
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'alasan' => $data['alasan'],
                    'id_pengguna' => $request->user()->id_pengguna,
                ]);
            });
        } catch (DomainException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        return redirect()->route('admin.blokir-slot.index')
            ->with('sukses', 'Slot jadwal berhasil diblokir.');
    }

    public function destroy(SlotTerblokir $blokirSlot): RedirectResponse
    {
        $blokirSlot->delete();

        return back()->with('sukses', 'Pemblokiran slot berhasil dibuka kembali.');
    }
}
